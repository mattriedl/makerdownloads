// Image converter: PNG, JPG and WEBP in any direction (plus GIF, BMP, AVIF and SVG as inputs).
import { $, baseName, canEncode, canvasToBlob, debounce, download, formatBytes, loadImage, makeZip, setupDropzone, showError, toCanvas } from './common.js';
import { gate } from './gate.js';
import { readDpi, writeDpi } from './imgmeta.js';

const TYPES = { png: 'image/png', jpg: 'image/jpeg', webp: 'image/webp' };

export default function init(root) {
    const format = $('[name=format]', root);
    const quality = $('[name=quality]', root);
    const qualityValue = $('[data-quality-value]', root);
    const background = $('[name=background]', root);
    const results = $('[data-results]', root);
    const zipButton = $('[data-zip]', root);
    let files = [];
    let outputs = [];
    let run = 0;

    // Preselect from the page (e.g. ?to=png) when given.
    const wanted = new URLSearchParams(location.search).get('to') || root.dataset.defaultFormat;
    if (wanted && TYPES[wanted]) format.value = wanted;

    const syncOptions = () => {
        const lossy = format.value !== 'png';
        root.querySelectorAll('[data-lossy-only]').forEach((el) => { el.hidden = !lossy; });
        root.querySelectorAll('[data-jpg-only]').forEach((el) => { el.hidden = format.value !== 'jpg'; });
        qualityValue.textContent = `${quality.value}%`;
    };

    const convertAll = async () => {
        showError(root, '');
        const mine = ++run;
        const type = TYPES[format.value];
        if (type === 'image/webp' && !(await canEncode(type))) {
            showError(root, "This browser can't save WEBP files. Chrome, Edge and Firefox can, and so can Safari 17 or newer.");
            return;
        }
        outputs = [];
        results.innerHTML = '';
        zipButton.hidden = true;
        for (const file of files) {
            const row = document.createElement('li');
            row.className = 'tool-result';
            row.innerHTML = '<span class="tool-result-name"></span><span class="tool-result-info">Converting…</span>';
            row.querySelector('.tool-result-name').textContent = file.name;
            results.append(row);
            try {
                const image = await loadImage(file);
                // JPG has no transparency: fill clear areas with the chosen color first.
                const canvas = toCanvas(image, image.width, image.height, format.value === 'jpg' ? background.value : null);
                image.source.close?.();
                if (image.url) URL.revokeObjectURL(image.url);
                let blob = await canvasToBlob(canvas, type, Number(quality.value) / 100);
                // Keep the original print resolution (DPI) when the new format can store it.
                if (format.value !== 'webp') {
                    const dpi = readDpi(new Uint8Array(await file.slice(0, 256 * 1024).arrayBuffer()));
                    if (dpi) blob = new Blob([writeDpi(new Uint8Array(await blob.arrayBuffer()), dpi.x)], { type });
                }
                if (mine !== run) return;
                const name = `${baseName(file.name)}.${format.value}`;
                outputs.push({ name, blob });
                row.querySelector('.tool-result-info').textContent = `${image.width} × ${image.height} px · ${formatBytes(file.size)} → ${formatBytes(blob.size)}`;
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn-quiet';
                button.textContent = `Download ${format.value.toUpperCase()}`;
                button.addEventListener('click', async () => { if (await gate(root)) download(blob, name); });
                row.append(button);
            } catch (error) {
                row.querySelector('.tool-result-info').textContent = error.message;
                row.classList.add('is-error');
            }
        }
        zipButton.hidden = outputs.length < 2;
    };

    setupDropzone($('[data-drop]', root), (picked) => {
        files = picked.slice(0, 50);
        if (picked.length > 50) showError(root, 'Converting the first 50 files. Add the rest in a second batch.');
        convertAll();
    });
    format.addEventListener('change', () => { syncOptions(); if (files.length) convertAll(); });
    quality.addEventListener('input', () => { syncOptions(); });
    quality.addEventListener('change', debounce(() => files.length && convertAll(), 150));
    background.addEventListener('change', () => files.length && format.value === 'jpg' && convertAll());
    zipButton.addEventListener('click', async () => {
        if (!(await gate(root, { batch: true }))) return;
        const entries = await Promise.all(outputs.map(async (o) => ({ name: o.name, data: new Uint8Array(await o.blob.arrayBuffer()) })));
        download(makeZip(entries), `converted-${format.value}.zip`);
    });
    syncOptions();
}
