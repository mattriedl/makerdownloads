// Living hinge generator: rows of staggered cuts that let a flat sheet bend.
import { $, download } from './common.js';
import { gate } from './gate.js';
import { drawShapes, rect, shapesToDxf, shapesToSvg } from './cutfile.js';

/** Staggered cut lines filling a width (along the cuts) × length (across them), in mm. */
export function hingeLines({ width, length, cut, bridge, spacing }) {
    const lines = [];
    const pitch = cut + bridge;
    const rows = Math.floor(length / spacing) + 1;
    const reach = Math.ceil(width / pitch) + 1;
    for (let r = 0; r < rows; r++) {
        const y = r * spacing;
        // Cuts are centred on the hinge; odd rows shift by half a step so the uncut bridges alternate.
        for (let k = -reach; k <= reach; k++) {
            const centre = width / 2 + (k + (r % 2 ? 0.5 : 0)) * pitch;
            const a = Math.max(0, centre - cut / 2); const b = Math.min(width, centre + cut / 2);
            if (b - a > 0.5) lines.push({ points: [[a, y], [b, y]], closed: false });
        }
    }
    return lines;
}

export default function init(root) {
    const form = $('[data-options]', root);
    const canvas = $('[data-preview]', root);
    const info = $('[data-info]', root);
    const opt = (n) => form.elements[n];
    root.querySelector('[data-loading]')?.remove();

    const shapes = () => {
        const f = opt('unit').value === 'in' ? 25.4 : 1;
        const p = { width: Number(opt('width').value) * f, length: Number(opt('bendLength').value) * f, cut: Number(opt('cut').value) * f, bridge: Number(opt('bridge').value) * f, spacing: Number(opt('spacing').value) * f };
        if (!(p.width > 0 && p.length > 0 && p.cut > 0 && p.bridge > 0 && p.spacing > 0.2)) return null;
        const lines = hingeLines(p);
        if (lines.length > 20000) return null;
        const out = lines.map((l) => ({ ...l, color: '#dc2626' }));
        const margin = Number(opt('margin').value) * f;
        if (opt('outline').checked) out.push({ ...rect(-margin, -margin, p.width + 2 * margin, p.length + 2 * margin), color: '#111827' });
        return { out, count: lines.length };
    };

    const render = () => {
        const s = shapes();
        $('[data-error]', root).hidden = !!s;
        if (!s) { $('[data-error]', root).textContent = 'Check the numbers: every value must be above zero, and very fine patterns are limited to 20,000 cuts.'; return; }
        drawShapes(canvas, s.out);
        info.textContent = `${s.count.toLocaleString()} cuts.`;
    };
    form.addEventListener('input', render);
    window.addEventListener('resize', render);
    const get = async (type) => {
        const s = shapes();
        if (!s || !(await gate(root))) return;
        if (type === 'svg') download(new Blob([shapesToSvg(s.out, { title: 'Living hinge' })], { type: 'image/svg+xml' }), 'living-hinge.svg');
        else download(new Blob([shapesToDxf(s.out.map((x) => ({ ...x, layer: x.color === '#111827' ? 'OUTLINE' : 'HINGE' })), { unit: opt('unit').value })], { type: 'application/dxf' }), 'living-hinge.dxf');
    };
    $('[data-download-svg]', root).addEventListener('click', () => get('svg'));
    $('[data-download-dxf]', root).addEventListener('click', () => get('dxf'));
    render();
}
