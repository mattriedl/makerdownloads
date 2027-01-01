// Kerf test: a square to measure, a slot comb for joint fit, and a kerf calculator.
import { $, download } from './common.js';
import { gate } from './gate.js';
import { drawShapes, rect, shapesToDxf, shapesToSvg } from './cutfile.js';

/** Test square plus a comb of slots from (thickness - 0.3) to (thickness + 0.3) in 0.1 mm steps. */
export function kerfTest({ square, thickness }) {
    const shapes = [rect(0, 0, square, square)];
    const widths = [];
    for (let k = -3; k <= 3; k++) widths.push(Math.round((thickness + k * 0.1) * 100) / 100);
    const x0 = square + 8; const depth = 10; const gap = 6;
    const combW = widths.reduce((s, w) => s + w + gap, gap);
    const h = depth + 8;
    // One outline: along the top, dip into each slot.
    const pts = [[x0, 0]];
    let x = x0 + gap;
    for (const w of widths) {
        pts.push([x, 0], [x, depth], [x + w, depth], [x + w, 0]);
        x += w + gap;
    }
    pts.push([x0 + combW, 0], [x0 + combW, h], [x0, h]);
    shapes.push({ points: pts, closed: true });
    return { shapes, widths };
}

export default function init(root) {
    const form = $('[data-options]', root);
    const canvas = $('[data-preview]', root);
    const result = $('[data-result]', root);
    const slots = $('[data-slots]', root);
    const opt = (n) => form.elements[n];
    root.querySelector('[data-loading]')?.remove();

    const test = () => kerfTest({ square: Number(opt('square').value) || 20, thickness: Number(opt('thickness').value) || 3 });
    const render = () => {
        const t = test();
        drawShapes(canvas, t.shapes, { maxHeight: 200 });
        slots.textContent = `Slots, left to right: ${t.widths.map((w) => `${w.toFixed(2)} mm`).join(', ')}.`;
        const nominal = Number(opt('square').value); const measured = Number(opt('measured').value);
        if (nominal > 0 && measured > 0 && measured <= nominal) {
            const kerf = nominal - measured;
            result.textContent = `Your kerf is ${kerf.toFixed(2)} mm (${(kerf / 25.4).toFixed(4)} in). Each cut edge moves ${(kerf / 2).toFixed(2)} mm into the material.`;
        } else if (measured > nominal) {
            result.textContent = 'The measured size is bigger than the drawn size. Check the measurement, and that the file imported at 100% scale.';
        } else {
            result.textContent = '';
        }
    };
    form.addEventListener('input', render);
    window.addEventListener('resize', render);
    const get = async (type) => {
        if (!(await gate(root))) return;
        const s = test().shapes;
        if (type === 'svg') download(new Blob([shapesToSvg(s, { title: 'Kerf test' })], { type: 'image/svg+xml' }), 'kerf-test.svg');
        else download(new Blob([shapesToDxf(s)], { type: 'application/dxf' }), 'kerf-test.dxf');
    };
    $('[data-download-svg]', root).addEventListener('click', () => get('svg'));
    $('[data-download-dxf]', root).addEventListener('click', () => get('dxf'));
    render();
}
