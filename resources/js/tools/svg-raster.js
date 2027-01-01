// SVG to PNG / JPG / WEBP at any pixel size, with the print DPI written into PNG and JPG files.
import { $, baseName, canEncode, canvasToBlob, debounce, download, setupDropzone, showError } from './common.js';
import { gate } from './gate.js';
import { writeDpi } from './imgmeta.js';
import { lengthPx } from './svgshapes.js';

const TYPES = { png: 'image/png', jpg: 'image/jpeg', webp: 'image/webp' };
const MAX_SIDE = 12000; // browsers refuse canvases much bigger than this

export default function init(root) {
    const form = $('[data-options]', root);
    const previewImg = $('[data-preview]', root);
    const info = $('[data-info]', root);
    const printSize = $('[data-print-size]', root);
    let svgDoc = null;
    let ratio = 1;
    let baseWidth = 0;
    let name = 'image';
    let rendered = null;

    const opt = (n) => form.elements[n];

    const sync = () => {
        root.querySelectorAll('[data-show-for-bg]').forEach((el) => { el.hidden = opt('background').value !== 'custom'; });
        root.querySelectorAll('[data-lossy-only]').forEach((el) => { el.hidden = opt('format').value === 'png'; });
        if (opt('format').value === 'jpg' && opt('background').value === 'transparent') opt('background').value = 'white';
        const dpi = Number(opt('dpi').value) || 0;
        const w = Number(opt('width').value) || 0; const h = Number(opt('height').value) || 0;
        printSize.textContent = dpi > 0 && w > 0 ? `Prints at ${(w / dpi).toFixed(2)} × ${(h / dpi).toFixed(2)} in (${((w / dpi) * 2.54).toFixed(1)} × ${((h / dpi) * 2.54).toFixed(1)} cm) at ${dpi} DPI.` : '';
    };

    const render = async () => {
        if (!svgDoc) return;
        showError(root, '');
        const w = Math.round(Number(opt('width').value));
        const h = Math.round(Number(opt('height').value));
        if (!(w > 0 && h > 0)) return;
        if (w > MAX_SIDE || h > MAX_SIDE) { showError(root, `Keep each side under ${MAX_SIDE.toLocaleString()} pixels; browsers can't draw bigger images.`); return; }
        const type = TYPES[opt('format').value];
        if (type === 'image/webp' && !(await canEncode(type))) { showError(root, "This browser can't save WEBP files. Pick PNG or JPG."); return; }

        const doc = svgDoc.cloneNode(true);
        doc.documentElement.setAttribute('width', w);
        doc.documentElement.setAttribute('height', h);
        const url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(doc)], { type: 'image/svg+xml' }));
        try {
            const img = new Image();
            img.src = url;
            await img.decode();
            const canvas = document.createElement('canvas');
            canvas.width = w; canvas.height = h;
            const ctx = canvas.getContext('2d');
            const bg = opt('background').value;
            if (bg !== 'transparent') { ctx.fillStyle = bg === 'white' ? '#ffffff' : opt('bgColor').value; ctx.fillRect(0, 0, w, h); }
            ctx.drawImage(img, 0, 0, w, h);
            let blob = await canvasToBlob(canvas, type, Number(opt('quality').value) / 100);
            const dpi = Number(opt('dpi').value);
            if (dpi > 0 && type !== 'image/webp') blob = new Blob([writeDpi(new Uint8Array(await blob.arrayBuffer()), dpi)], { type });
            if (rendered?.url) URL.revokeObjectURL(rendered.url);
            rendered = { blob, url: URL.createObjectURL(blob) };
            previewImg.src = rendered.url;
            info.textContent = `${w} × ${h} px, ${(blob.size / 1024).toFixed(0)} KB`;
        } catch {
            showError(root, "The browser couldn't draw this SVG. Files that link to outside images or fonts may need those embedded first.");
        } finally {
            URL.revokeObjectURL(url);
        }
    };
    const renderSoon = debounce(render, 350);

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        let text = await file.text();
        // Without the SVG namespace a browser won't draw the file as an image; add it when missing.
        if (!/<svg[^>]*\sxmlns\s*=\s*["']http:\/\/www\.w3\.org\/2000\/svg["']/i.test(text)) text = text.replace(/<svg\b/i, '<svg xmlns="http://www.w3.org/2000/svg"');
        const doc = new DOMParser().parseFromString(text, 'image/svg+xml');
        const el = doc.documentElement;
        if (!el || el.localName !== 'svg' || doc.querySelector('parsererror')) { showError(root, "That file doesn't look like a valid SVG."); return; }
        const vb = (el.getAttribute('viewBox') || '').trim().split(/[\s,]+/).map(Number);
        const hasVb = vb.length === 4 && vb[2] > 0 && vb[3] > 0;
        let w = /%/.test(el.getAttribute('width') || '') ? null : lengthPx(el.getAttribute('width'));
        let h = /%/.test(el.getAttribute('height') || '') ? null : lengthPx(el.getAttribute('height'));
        if (hasVb) {
            if (w == null && h == null) { w = vb[2]; h = vb[3]; }
            else if (w == null) w = (h * vb[2]) / vb[3];
            else if (h == null) h = (w * vb[3]) / vb[2];
        } else if (w && h) {
            el.setAttribute('viewBox', `0 0 ${w} ${h}`); // lets the picture scale to the new size
        } else {
            showError(root, "This SVG has no size or viewBox, so it's drawn at the default 300 × 150 pixels.");
            w = 300; h = 150;
            el.setAttribute('viewBox', '0 0 300 150');
        }
        svgDoc = doc;
        ratio = h / w;
        baseWidth = w;
        name = baseName(file.name);
        // Start at 2000 px wide (or the file's own size if bigger): sharp enough for most prints and cutting software.
        opt('width').value = Math.round(Math.max(2000, w));
        opt('height').value = Math.round(opt('width').value * ratio);
        root.querySelector('[data-workspace]').hidden = false;
        sync();
        render();
    });

    form.addEventListener('input', (event) => {
        if (event.target.name === 'width') opt('height').value = Math.round(Number(opt('width').value) * ratio);
        if (event.target.name === 'height') opt('width').value = Math.round(Number(opt('height').value) / ratio);
        sync();
        renderSoon();
    });
    root.querySelectorAll('[data-scale]').forEach((button) => button.addEventListener('click', () => {
        if (!baseWidth) return;
        opt('width').value = Math.round(baseWidth * Number(button.dataset.scale));
        opt('height').value = Math.round(opt('width').value * ratio);
        sync();
        render();
    }));
    $('[data-download]', root).addEventListener('click', async () => {
        if (rendered && (await gate(root))) download(rendered.blob, `${name}.${opt('format').value}`);
    });
    sync();
}
