// DPI converter and print-size calculator: change the DPI saved in a PNG or JPG without touching
// the pixels, or resample the picture to an exact print size at a chosen DPI.
import { $, baseName, canvasToBlob, download, formatBytes, loadImage, setupDropzone, showError, toCanvas } from './common.js';
import { gate } from './gate.js';
import { isJpeg, isPng, readDpi, writeDpi } from './imgmeta.js';
import { round } from './vector.js';

const PER_INCH = { in: 1, cm: 2.54, mm: 25.4 };

export default function init(root) {
    const form = $('[data-options]', root);
    const current = $('[data-current]', root);
    const result = $('[data-result]', root);
    const warning = $('[data-warning]', root);
    let file = null; let bytes = null; let image = null; let savedDpi = null;
    let lastUnit = 'in';

    const opt = (n) => form.elements[n];
    const action = () => form.elements.action.value;

    const targetPixels = () => {
        const dpi = Number(opt('dpi').value) || 0;
        if (action() === 'set') return { w: image.width, h: image.height, dpi };
        const unit = opt('printUnit').value;
        const w = Math.round((Number(opt('printWidth').value) / PER_INCH[unit]) * dpi);
        return { w, h: Math.round((w * image.height) / image.width), dpi };
    };

    const describe = () => {
        if (!image) return;
        root.querySelectorAll('[data-show-for]').forEach((el) => { el.hidden = el.dataset.showFor !== action(); });
        const dpi = Number(opt('dpi').value) || 0;
        const unit = opt('printUnit').value;
        const { w, h } = targetPixels();
        if (!(dpi > 0) || !(w > 0)) { result.textContent = ''; return; }
        const inW = w / dpi; const inH = h / dpi;
        result.textContent = `Result: ${w.toLocaleString()} × ${h.toLocaleString()} px at ${dpi} DPI, which prints ${round(inW * PER_INCH[unit], 2)} × ${round(inH * PER_INCH[unit], 2)} ${unit}.`;
        const enlarge = w / image.width;
        warning.textContent = action() === 'resize' && enlarge > 1.05
            ? `This enlarges the picture ${round(enlarge, 1)}×. Enlarging adds pixels but can't add detail, so edges may look soft up close. A bigger original, or a vector (SVG) version, prints sharper.`
            : '';
        warning.hidden = !warning.textContent;
    };

    setupDropzone($('[data-drop]', root), async ([picked]) => {
        showError(root, '');
        try {
            image = await loadImage(picked);
            file = picked;
            bytes = new Uint8Array(await picked.arrayBuffer());
            savedDpi = readDpi(bytes);
            const at = (d) => `${round(image.width / d, 2)} × ${round(image.height / d, 2)} in`;
            current.innerHTML = '';
            const lines = [
                `${image.width.toLocaleString()} × ${image.height.toLocaleString()} pixels, ${formatBytes(picked.size)}.`,
                savedDpi ? `Saved at ${savedDpi.x} DPI, so it prints ${at(savedDpi.x)} by default.` : "The file doesn't store a DPI. Most programs then assume 72 or 96 DPI.",
                `At 300 DPI it prints ${at(300)}; at 150 DPI, ${at(150)}.`,
            ];
            lines.forEach((t) => { const li = document.createElement('li'); li.textContent = t; current.append(li); });
            const unit = opt('printUnit').value;
            opt('printWidth').value = round((image.width / 300) * PER_INCH[unit], 2);
            opt('printHeight').value = round((image.height / 300) * PER_INCH[unit], 2);
            root.querySelector('[data-workspace]').hidden = false;
            describe();
        } catch (error) {
            showError(root, error.message);
        }
    });

    form.addEventListener('input', (event) => {
        if (!image) return;
        const unit = opt('printUnit').value;
        if (event.target.name === 'printWidth') opt('printHeight').value = round((Number(opt('printWidth').value) * image.height) / image.width, 3);
        if (event.target.name === 'printHeight') opt('printWidth').value = round((Number(opt('printHeight').value) * image.width) / image.height, 3);
        if (event.target.name === 'printUnit') {
            // Same physical size, new unit.
            const inches = Number(opt('printWidth').value) / PER_INCH[lastUnit];
            opt('printWidth').value = round(inches * PER_INCH[unit], 3);
            opt('printHeight').value = round(((inches * image.height) / image.width) * PER_INCH[unit], 3);
            lastUnit = unit;
        }
        describe();
    });
    root.querySelectorAll('[data-dpi]').forEach((b) => b.addEventListener('click', () => { opt('dpi').value = b.dataset.dpi; describe(); }));

    $('[data-download]', root).addEventListener('click', async () => {
        if (!image) return;
        showError(root, '');
        const { w, h, dpi } = targetPixels();
        if (!(dpi >= 1 && dpi <= 65535)) { showError(root, 'Enter a DPI between 1 and 65535.'); return; }
        if (w > 16000 || h > 16000) { showError(root, 'That size is too big for a browser to draw. Lower the DPI or the print size.'); return; }
        if (!(await gate(root))) return;
        let format = opt('format').value;
        if (format === 'same') format = isJpeg(bytes) ? 'jpg' : 'png';
        const type = format === 'jpg' ? 'image/jpeg' : 'image/png';
        let out;
        // Changing only the DPI of a PNG or JPG edits the file's header: no quality is lost.
        if (action() === 'set' && ((format === 'png' && isPng(bytes)) || (format === 'jpg' && isJpeg(bytes)))) {
            out = writeDpi(bytes, dpi);
        } else {
            const canvas = toCanvas(image, w, h, format === 'jpg' ? '#ffffff' : null);
            const blob = await canvasToBlob(canvas, type, 0.92);
            out = writeDpi(new Uint8Array(await blob.arrayBuffer()), dpi);
        }
        download(new Blob([out], { type }), `${baseName(file.name)}-${dpi}dpi.${format}`);
    });
}
