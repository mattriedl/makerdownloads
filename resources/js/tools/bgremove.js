// Background remover for plain backgrounds: clears pixels close to the background color,
// starting from the edges (or everywhere), with a soft edge. Not for busy photo backgrounds.
import { $, baseName, canvasToBlob, debounce, download, loadImage, setupDropzone, showError, toCanvas } from './common.js';
import { gate } from './gate.js';
import { readDpi, writeDpi } from './imgmeta.js';

/** Alpha mask: 0 = background. pixels RGBA, color [r,g,b], tolerance 0-100. */
export function backgroundMask(pixels, w, h, color, tolerance, fromEdges) {
    const n = w * h;
    const limit = (tolerance / 100) * 441.7; // 441.7 = largest RGB distance
    const near = new Uint8Array(n);
    for (let i = 0; i < n; i++) {
        const dr = pixels[i * 4] - color[0]; const dg = pixels[i * 4 + 1] - color[1]; const db = pixels[i * 4 + 2] - color[2];
        near[i] = pixels[i * 4 + 3] < 8 || Math.sqrt(dr * dr + dg * dg + db * db) <= limit ? 1 : 0;
    }
    if (!fromEdges) return near;
    const bg = new Uint8Array(n);
    const stack = new Int32Array(n);
    let top = 0;
    const push = (p) => { if (near[p] && !bg[p]) { bg[p] = 1; stack[top++] = p; } };
    for (let x = 0; x < w; x++) { push(x); push((h - 1) * w + x); }
    for (let y = 0; y < h; y++) { push(y * w); push(y * w + w - 1); }
    while (top) {
        const p = stack[--top]; const x = p % w;
        if (x > 0) push(p - 1);
        if (x < w - 1) push(p + 1);
        if (p >= w) push(p - w);
        if (p < n - w) push(p + w);
    }
    return bg;
}

/** Most common color along the border, a good guess for a plain background. */
export function borderColor(pixels, w, h) {
    const counts = new Map();
    const add = (p) => {
        const key = ((pixels[p * 4] >> 3) << 10) | ((pixels[p * 4 + 1] >> 3) << 5) | (pixels[p * 4 + 2] >> 3);
        counts.set(key, (counts.get(key) || 0) + 1);
    };
    for (let x = 0; x < w; x++) { add(x); add((h - 1) * w + x); }
    for (let y = 0; y < h; y++) { add(y * w); add(y * w + w - 1); }
    let best = 0; let bestKey = 0;
    counts.forEach((c, k) => { if (c > best) { best = c; bestKey = k; } });
    return [((bestKey >> 10) & 31) * 8 + 4, ((bestKey >> 5) & 31) * 8 + 4, (bestKey & 31) * 8 + 4];
}

export default function init(root) {
    const form = $('[data-options]', root);
    const view = $('[data-preview]', root);
    const swatch = $('[data-swatch]', root);
    let file = null; let base = null; let color = [255, 255, 255]; let dpi = null; let output = null;
    const opt = (n) => form.elements[n];

    const process = () => {
        if (!base) return;
        const { width: w, height: h } = base;
        const src = base.getContext('2d').getImageData(0, 0, w, h);
        const mask = backgroundMask(src.data, w, h, color, Number(opt('tolerance').value), opt('scope').value === 'edges');
        const out = new ImageData(new Uint8ClampedArray(src.data), w, h);
        const soft = opt('soften').checked;
        for (let p = 0; p < w * h; p++) {
            if (mask[p]) { out.data[p * 4 + 3] = 0; continue; }
            if (!soft) continue;
            // Pixels touching the cleared area become half see-through, which hides jagged edges.
            const x = p % w;
            if ((x > 0 && mask[p - 1]) || (x < w - 1 && mask[p + 1]) || (p >= w && mask[p - w]) || (p < w * h - w && mask[p + w])) out.data[p * 4 + 3] = Math.round(out.data[p * 4 + 3] * 0.5);
        }
        output = document.createElement('canvas');
        output.width = w; output.height = h;
        output.getContext('2d').putImageData(out, 0, 0);
        output.className = 'block w-full h-auto';
        view.replaceChildren(output);
        swatch.style.background = `rgb(${color.join(',')})`;
        $('[data-color-text]', root).textContent = `rgb(${color.join(', ')})`;
    };
    const processSoon = debounce(process, 120);

    setupDropzone($('[data-drop]', root), async ([picked]) => {
        showError(root, '');
        try {
            const image = await loadImage(picked);
            if (image.width * image.height > 25_000_000) throw new Error('That image is very large. Please use one under 25 megapixels.');
            file = picked;
            base = toCanvas(image);
            dpi = readDpi(new Uint8Array(await picked.slice(0, 256 * 1024).arrayBuffer()));
            const px = base.getContext('2d').getImageData(0, 0, base.width, base.height).data;
            color = borderColor(px, base.width, base.height);
            root.querySelector('[data-workspace]').hidden = false;
            process();
        } catch (error) {
            showError(root, error.message);
        }
    });

    // Click the picture to pick the background color yourself.
    view.addEventListener('click', (event) => {
        if (!base) return;
        const rect = view.getBoundingClientRect();
        const x = Math.floor(((event.clientX - rect.left) / rect.width) * base.width);
        const y = Math.floor(((event.clientY - rect.top) / rect.height) * base.height);
        const d = base.getContext('2d').getImageData(Math.min(base.width - 1, Math.max(0, x)), Math.min(base.height - 1, Math.max(0, y)), 1, 1).data;
        color = [d[0], d[1], d[2]];
        process();
    });
    form.addEventListener('input', () => { $('[data-tolerance-value]', root).textContent = opt('tolerance').value; processSoon(); });
    $('[data-download]', root).addEventListener('click', async () => {
        if (!output || !(await gate(root))) return;
        let bytes = new Uint8Array(await (await canvasToBlob(output, 'image/png')).arrayBuffer());
        if (dpi) bytes = writeDpi(bytes, dpi.x);
        download(new Blob([bytes], { type: 'image/png' }), `${baseName(file.name)}-no-background.png`);
    });
}
