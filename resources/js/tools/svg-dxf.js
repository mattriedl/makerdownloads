// SVG to DXF: keeps the designer's real curves (no tracing) and writes an R12 DXF in mm or inches.
import { $, baseName, download, setupDropzone, showError } from './common.js';
import { gate } from './gate.js';
import { buildDxf, layerName } from './dxf.js';
import { bounds, parseSvg } from './svgshapes.js';
import { round } from './vector.js';

const PX_PER = { mm: 96 / 25.4, in: 96 };

export default function init(root) {
    const form = $('[data-options]', root);
    const canvas = $('[data-preview]', root);
    const stats = $('[data-stats]', root);
    const notes = $('[data-notes]', root);
    const detected = $('[data-detected]', root);
    let parsed = null;
    let name = 'drawing';

    const opt = (n) => form.elements[n];

    const scaled = () => {
        const unit = opt('unit').value;
        const box = bounds(parsed.shapes);
        let factor = 1 / PX_PER[unit]; // px -> output unit
        if (opt('resize').checked && Number(opt('width').value) > 0 && box.width > 0) factor = Number(opt('width').value) / box.width;
        return { unit, box, factor };
    };

    const toShapes = () => {
        const { box, factor } = scaled();
        const byColor = opt('layers').value === 'color';
        const names = new Map();
        const layerFor = (color) => {
            if (!byColor) return 'CUT';
            const key = String(color || 'black').toLowerCase();
            if (!names.has(key)) names.set(key, layerName(key.replace(/^#/, 'COLOR_'), `COLOR_${names.size + 1}`));
            return names.get(key);
        };
        // Put the drawing's lower-left corner at 0,0 and flip Y (DXF Y points up).
        const tx = ([x, y]) => [(x - box.minX) * factor, (box.maxY - y) * factor];
        return parsed.shapes.map((s) => (s.circle
            ? { layer: layerFor(s.color), circle: [(s.circle[0] - box.minX) * factor, (box.maxY - s.circle[1]) * factor, s.circle[2] * factor] }
            : { layer: layerFor(s.color), points: s.points.map(tx), closed: s.closed }));
    };

    const render = () => {
        if (!parsed) return;
        const { unit, box, factor } = scaled();
        const w = box.width * factor; const h = box.height * factor;
        opt('width').disabled = !opt('resize').checked;
        stats.textContent = `${parsed.shapes.length} outline${parsed.shapes.length === 1 ? '' : 's'}, ${round(w, 2)} × ${round(h, 2)} ${unit}.`;

        // Preview: draw the outlines as they'll appear in the DXF.
        const ctx = canvas.getContext('2d');
        const cw = canvas.clientWidth || 600;
        const ratio = window.devicePixelRatio || 1;
        const ch = Math.max(120, Math.min(520, cw * (box.height / (box.width || 1))));
        canvas.width = cw * ratio; canvas.height = ch * ratio; canvas.style.height = `${ch}px`;
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, cw, ch);
        const pad = 10;
        const s = Math.min((cw - pad * 2) / (box.width || 1), (ch - pad * 2) / (box.height || 1));
        const ox = (cw - box.width * s) / 2; const oy = (ch - box.height * s) / 2;
        ctx.strokeStyle = '#111827';
        ctx.lineWidth = 1;
        for (const sh of parsed.shapes) {
            ctx.beginPath();
            if (sh.circle) ctx.arc(ox + (sh.circle[0] - box.minX) * s, oy + (sh.circle[1] - box.minY) * s, sh.circle[2] * s, 0, Math.PI * 2);
            else sh.points.forEach(([x, y], i) => ctx[i ? 'lineTo' : 'moveTo'](ox + (x - box.minX) * s, oy + (y - box.minY) * s));
            if (sh.closed) ctx.closePath();
            ctx.stroke();
        }
    };

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        try {
            name = baseName(file.name);
            parsed = parseSvg(await file.text(), { tolPx: 0.05 * PX_PER.mm }); // curves within 0.05 mm
            if (!parsed.shapes.length) throw new Error('No shapes found to convert. If the design is text, convert the text to paths first (Inkscape: Path > Object to Path).');
            const box = bounds(parsed.shapes);
            const mm = (px) => round(px / PX_PER.mm, 1);
            detected.textContent = parsed.sizeKnown
                ? `The file says its page is ${mm(parsed.widthPx)} × ${mm(parsed.heightPx)} mm; the drawing itself is ${mm(box.width)} × ${mm(box.height)} mm.`
                : `The file doesn't state a page size, so it's read at 96 pixels per inch: the drawing is ${mm(box.width)} × ${mm(box.height)} mm.`;
            opt('width').value = round(box.width / PX_PER[opt('unit').value], 2);
            const warn = [];
            if (parsed.skipped.text) warn.push(`${parsed.skipped.text} text element${parsed.skipped.text === 1 ? ' was' : 's were'} left out. Turn text into paths in your design program (Inkscape: Path > Object to Path), then convert again.`);
            if (parsed.skipped.images) warn.push(`${parsed.skipped.images} embedded picture${parsed.skipped.images === 1 ? ' was' : 's were'} left out: pictures have no outlines to cut. Use the PNG to DXF tool for those.`);
            const open = parsed.shapes.filter((s) => !s.circle && !s.closed).length;
            if (open) warn.push(`${open} line${open === 1 ? ' is' : 's are'} open (not closed shapes). That's normal for score or engrave lines, but a cut-out piece needs a closed outline.`);
            notes.innerHTML = '';
            warn.forEach((t) => { const li = document.createElement('li'); li.textContent = t; notes.append(li); });
            notes.hidden = !warn.length;
            root.querySelector('[data-workspace]').hidden = false;
            render();
        } catch (error) {
            parsed = null;
            root.querySelector('[data-workspace]').hidden = true;
            showError(root, error.message);
        }
    });

    form.addEventListener('input', render);
    opt('unit').addEventListener('change', () => {
        const w = Number(opt('width').value) || 0;
        opt('width').value = opt('unit').value === 'in' ? round(w / 25.4, 3) : round(w * 25.4, 2);
        render();
    });
    window.addEventListener('resize', render);

    $('[data-download]', root).addEventListener('click', async () => {
        if (!parsed || !(await gate(root))) return;
        const { text } = buildDxf(toShapes(), { units: opt('unit').value });
        download(new Blob([text], { type: 'application/dxf' }), `${name}.dxf`);
    });
}
