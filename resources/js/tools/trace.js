// Image to SVG / DXF: traces a PNG or JPG into vector outlines (black & white for cutting, or layered color).
import { $, baseName, debounce, download, loadImage, setupDropzone, showError, toCanvas } from './common.js';
import { gate } from './gate.js';
import { countNodes, layersToDxf, layersToSvg, round } from './vector.js';

export default function init(root) {
    const form = $('[data-options]', root);
    const preview = $('[data-preview]', root);
    const original = $('[data-original]', root);
    const stats = $('[data-stats]', root);
    const output = $('[data-output]', root);
    const busy = $('[data-busy]', root);
    const outWidth = $('[name=outWidth]', root);
    const outUnit = $('[name=outUnit]', root);
    const outHeight = $('[data-out-height]', root);
    const worker = new Worker(new URL('./trace-worker.js', import.meta.url), { type: 'module' });

    let source = null; // { name, pixels, width, height, scale, origWidth, origHeight }
    let result = null;
    let job = 0;

    const value = (name) => form.elements[name];
    const settings = () => ({
        threshold: Number(value('threshold').value),
        invert: value('invert').checked,
        colors: Number(value('colors').value),
        dropWhite: value('dropWhite').checked,
        speckle: Number(value('speckle').value),
        smoothing: Number(value('smoothing').value),
        blur: Number(value('blur').value),
    });
    const mode = () => form.elements.mode.value;

    const syncLabels = () => {
        root.querySelectorAll('[data-show-for]').forEach((el) => { el.hidden = el.dataset.showFor !== mode(); });
        root.querySelectorAll('[data-value-of]').forEach((el) => { el.textContent = value(el.dataset.valueOf).value; });
        if (source) {
            const w = Number(outWidth.value) || 0;
            outHeight.textContent = w ? `${round((w * source.origHeight) / source.origWidth, 2)} ${outUnit.value} tall` : '';
        }
    };

    worker.onmessage = (event) => {
        const data = event.data;
        if (data.id !== job) return; // an older trace finished after settings changed
        busy.hidden = true;
        if (data.error) { showError(root, `Tracing failed: ${data.error}`); return; }
        result = data;
        const { paths, nodes } = countNodes(data.layers);
        if (!paths) {
            preview.innerHTML = '';
            stats.textContent = 'Nothing to trace with these settings. Try moving the threshold, or turn on Invert.';
            output.hidden = true;
            return;
        }
        preview.innerHTML = layersToSvg(data.layers, data, null).replace(/^<\?xml[^>]*>\s*/, '');
        const svg = preview.querySelector('svg');
        svg.removeAttribute('width'); svg.removeAttribute('height');
        svg.setAttribute('role', 'img');
        svg.setAttribute('aria-label', 'Traced result');
        const colors = data.layers.length;
        stats.textContent = `${paths} outlines, ${nodes.toLocaleString()} points${mode() === 'color' ? `, ${colors} color${colors === 1 ? '' : 's'}` : ''}.`;
        output.hidden = false;
    };

    const trace = () => {
        if (!source) return;
        showError(root, '');
        busy.hidden = false;
        job += 1;
        // The worker takes ownership of the pixel copy it's sent.
        const pixels = source.pixels.slice();
        worker.postMessage({ id: job, width: source.width, height: source.height, pixels: pixels.buffer, mode: mode(), settings: settings() }, [pixels.buffer]);
    };
    const traceSoon = debounce(trace, 300);

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        try {
            const image = await loadImage(file);
            // Small pictures trace smoother when enlarged first; huge ones are reduced to keep it quick.
            const long = Math.max(image.width, image.height);
            const scale = long < 1000 ? Math.min(4, 1000 / long) : (long > 2000 ? 2000 / long : 1);
            const canvas = toCanvas(image, image.width * scale, image.height * scale);
            const pixels = canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data;
            source = { name: file.name, pixels, width: canvas.width, height: canvas.height, scale, origWidth: image.width, origHeight: image.height };
            original.src = canvas.toDataURL('image/png');
            original.hidden = false;
            image.source.close?.();
            if (image.url) URL.revokeObjectURL(image.url);
            value('threshold').value = otsu(pixels);
            // Default size: the picture's pixel size at 96 pixels per inch (change it to the size you'll cut).
            outWidth.value = outUnit.value === 'in' ? round(image.width / 96, 2) : round((image.width / 96) * 25.4, 1);
            root.querySelector('[data-workspace]').hidden = false;
            syncLabels();
            trace();
        } catch (error) {
            showError(root, error.message);
        }
    });

    form.addEventListener('input', (event) => {
        syncLabels();
        if (!['outWidth', 'outUnit'].includes(event.target.name)) traceSoon();
    });
    outUnit.addEventListener('change', () => {
        const w = Number(outWidth.value) || 0;
        outWidth.value = outUnit.value === 'in' ? round(w / 25.4, 3) : round(w * 25.4, 2);
        syncLabels();
    });

    const size = () => {
        const w = Number(outWidth.value);
        return w > 0 ? { width: w, unit: outUnit.value } : null;
    };
    $('[data-download-svg]', root).addEventListener('click', async () => {
        if (!result || !(await gate(root))) return;
        download(new Blob([layersToSvg(result.layers, result, size())], { type: 'image/svg+xml' }), `${baseName(source.name)}.svg`);
    });
    $('[data-download-dxf]', root).addEventListener('click', async () => {
        if (!result) return;
        const s = size();
        if (!s) { showError(root, 'Enter the finished width first, so the DXF cuts at the right size.'); return; }
        if (!(await gate(root))) return;
        const text = layersToDxf(result.layers, result, { width: s.width, unit: s.unit });
        download(new Blob([text], { type: 'application/dxf' }), `${baseName(source.name)}.dxf`);
    });

    syncLabels();
}

/** Otsu's method: the grey level that best splits the picture into dark and light. */
function otsu(d) {
    const hist = new Array(256).fill(0);
    let total = 0;
    for (let i = 0; i < d.length; i += 4) {
        const a = d[i + 3] / 255;
        const grey = (0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2]) * a + 255 * (1 - a);
        hist[Math.round(grey)]++;
        total++;
    }
    let sum = 0;
    for (let t = 0; t < 256; t++) sum += t * hist[t];
    let sumB = 0; let wB = 0; let best = 0; let threshold = 128;
    for (let t = 0; t < 256; t++) {
        wB += hist[t];
        if (!wB) continue;
        const wF = total - wB;
        if (!wF) break;
        sumB += t * hist[t];
        const mB = sumB / wB; const mF = (sum - sumB) / wF;
        const between = wB * wF * (mB - mF) ** 2;
        if (between > best) { best = between; threshold = t + 1; }
    }
    return Math.min(250, Math.max(5, threshold));
}
