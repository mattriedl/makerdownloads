// Finger-joint box maker (UI): panels as SVG or DXF for laser cutters and CNC.
import { $, download } from './common.js';
import { gate } from './gate.js';
import { boxPanels, layout } from './boxgeo.js';
import { drawShapes, shapesToDxf, shapesToSvg } from './cutfile.js';

export default function init(root) {
    const form = $('[data-options]', root);
    const canvas = $('[data-preview]', root);
    const info = $('[data-info]', root);
    const opt = (n) => form.elements[n];
    root.querySelector('[data-loading]')?.remove();

    const build = () => {
        const f = opt('unit').value === 'in' ? 25.4 : 1;
        const t = Number(opt('thickness').value) * f;
        let w = Number(opt('width').value) * f; let d = Number(opt('depth').value) * f; let h = Number(opt('height').value) * f;
        const lid = opt('lid').checked;
        if (opt('measure').value === 'inside') { w += 2 * t; d += 2 * t; h += lid ? 2 * t : t; }
        const finger = Number(opt('finger').value) * f;
        const kerf = Number(opt('kerf').value) * f;
        if (!(t > 0 && w > 4 * t && d > 4 * t && h > 3 * t && finger > 0)) return null;
        return { panels: boxPanels({ width: w, depth: d, height: h, thickness: t, finger, kerf, lid }), w, d, h, t, finger };
    };

    const render = () => {
        const box = build();
        $('[data-error]', root).hidden = !!box;
        if (!box) { $('[data-error]', root).textContent = 'Check the sizes: each side needs to be more than four times the material thickness.'; return; }
        const shapes = layout(box.panels, 5).map((p) => ({ points: p.points, closed: true }));
        drawShapes(canvas, shapes);
        const u = opt('unit').value; const f = u === 'in' ? 25.4 : 1;
        const fmt = (v) => `${Math.round((v / f) * 100) / 100} ${u}`;
        info.textContent = `Outside size ${fmt(box.w)} × ${fmt(box.d)} × ${fmt(box.h)}, ${box.panels.length} panels.`
            + (box.finger < 2 * box.t ? ' Fingers narrower than twice the thickness can be fragile.' : '');
    };

    const shapes = () => layout(build().panels, 5).map((p) => ({ points: p.points, closed: true }));
    form.addEventListener('input', render);
    window.addEventListener('resize', render);
    $('[data-download-svg]', root).addEventListener('click', async () => {
        if (!build() || !(await gate(root))) return;
        download(new Blob([shapesToSvg(shapes(), { title: 'Finger joint box' })], { type: 'image/svg+xml' }), 'finger-joint-box.svg');
    });
    $('[data-download-dxf]', root).addEventListener('click', async () => {
        if (!build() || !(await gate(root))) return;
        download(new Blob([shapesToDxf(shapes(), { unit: opt('unit').value })], { type: 'application/dxf' }), 'finger-joint-box.dxf');
    });
    render();
}
