// Mirror (flip) an image or SVG for iron-on transfers, sublimation and glass etching.
import { $, baseName, canvasToBlob, download, isSvgFile, loadImage, setupDropzone, showError } from './common.js';
import { gate } from './gate.js';
import { readDpi, writeDpi } from './imgmeta.js';

export default function init(root) {
    const form = $('[data-options]', root);
    const preview = $('[data-preview]', root);
    let file = null; let image = null; let svgText = null; let dpi = null;
    const opt = (n) => form.elements[n];

    const transform = () => ({ h: opt('flipH').checked, v: opt('flipV').checked, turns: Number(opt('rotate').value) / 90 });

    const drawCanvas = () => {
        const { h, v, turns } = transform();
        const swap = turns % 2 === 1;
        const canvas = document.createElement('canvas');
        canvas.width = swap ? image.height : image.width;
        canvas.height = swap ? image.width : image.height;
        const ctx = canvas.getContext('2d');
        ctx.translate(canvas.width / 2, canvas.height / 2);
        ctx.rotate((turns * Math.PI) / 2);
        ctx.scale(h ? -1 : 1, v ? -1 : 1);
        ctx.drawImage(image.source, -image.width / 2, -image.height / 2);
        return canvas;
    };

    /** SVG stays a vector: wrap the artwork in a transform. */
    const mirroredSvg = () => {
        const doc = new DOMParser().parseFromString(svgText, 'image/svg+xml');
        const svg = doc.documentElement;
        const vb = (svg.getAttribute('viewBox') || '').trim().split(/[\s,]+/).map(Number);
        const [x, y, w, hgt] = vb.length === 4 && vb[2] > 0 ? vb : [0, 0, parseFloat(svg.getAttribute('width')) || 300, parseFloat(svg.getAttribute('height')) || 150];
        if (vb.length !== 4) svg.setAttribute('viewBox', `${x} ${y} ${w} ${hgt}`);
        const { h, v, turns } = transform();
        const cx = x + w / 2; const cy = y + hgt / 2;
        const g = doc.createElementNS('http://www.w3.org/2000/svg', 'g');
        g.setAttribute('transform', `translate(${cx} ${cy}) rotate(${turns * 90}) scale(${h ? -1 : 1} ${v ? -1 : 1}) translate(${-cx} ${-cy})`);
        [...svg.childNodes].forEach((n) => {
            if (n.nodeType === 1 && ['defs', 'style', 'title', 'metadata'].includes(n.localName)) return;
            g.append(n);
        });
        svg.append(g);
        if (turns % 2 === 1) {
            // A quarter turn swaps the page's width and height.
            svg.setAttribute('viewBox', `${cx - hgt / 2} ${cy - w / 2} ${hgt} ${w}`);
            const W = svg.getAttribute('width'); const H = svg.getAttribute('height');
            if (W && H) { svg.setAttribute('width', H); svg.setAttribute('height', W); }
        }
        return new XMLSerializer().serializeToString(doc);
    };

    const render = () => {
        if (!file) return;
        if (svgText) {
            preview.innerHTML = '';
            const img = new Image();
            img.alt = 'Mirrored preview';
            img.src = URL.createObjectURL(new Blob([mirroredSvg()], { type: 'image/svg+xml' }));
            preview.append(img);
        } else {
            preview.replaceChildren(Object.assign(drawCanvas(), { className: 'block w-full h-auto' }));
        }
    };

    setupDropzone($('[data-drop]', root), async ([picked]) => {
        showError(root, '');
        try {
            file = picked;
            svgText = isSvgFile(picked) ? await picked.text() : null;
            if (!svgText) {
                image = await loadImage(picked);
                dpi = readDpi(new Uint8Array(await picked.slice(0, 256 * 1024).arrayBuffer()));
            }
            root.querySelector('[data-workspace]').hidden = false;
            render();
        } catch (error) {
            showError(root, error.message);
        }
    });
    form.addEventListener('input', render);
    $('[data-download]', root).addEventListener('click', async () => {
        if (!file || !(await gate(root))) return;
        if (svgText) {
            download(new Blob([mirroredSvg()], { type: 'image/svg+xml' }), `${baseName(file.name)}-mirrored.svg`);
            return;
        }
        let bytes = new Uint8Array(await (await canvasToBlob(drawCanvas(), 'image/png')).arrayBuffer());
        if (dpi) bytes = writeDpi(bytes, dpi.x); // keep the print size
        download(new Blob([bytes], { type: 'image/png' }), `${baseName(file.name)}-mirrored.png`);
    });
}
