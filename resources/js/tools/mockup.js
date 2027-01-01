// T-shirt mockup: place a design on a shirt in any color, drag it into place, save a PNG.
import { $, baseName, canvasToBlob, download, loadImage, setupDropzone, showError } from './common.js';
import { gate } from './gate.js';

const W = 1000; const H = 1100;
// An original flat front-view T-shirt outline, drawn for this tool.
const SHIRT = 'M352 86Q500 178 648 86L828 136Q914 222 982 338L858 428L800 372L804 1046Q500 1086 196 1046L200 372L142 428L18 338Q86 222 172 136Z';
const NECK = 'M352 86Q500 178 648 86Q626 122 500 150Q374 122 352 86Z';
const PRINT_AREA = { x: 320, y: 230, w: 360, h: 470 }; // chest print area guide

export default function init(root) {
    const form = $('[data-options]', root);
    const canvas = $('[data-preview]', root);
    const ctx = canvas.getContext('2d');
    canvas.width = W; canvas.height = H;
    let design = null; let name = 'design';
    let pos = { x: PRINT_AREA.x + PRINT_AREA.w / 2, y: PRINT_AREA.y + 160 }; // centre of the design
    const opt = (n) => form.elements[n];
    const shirt = new Path2D(SHIRT);

    const size = () => {
        const w = (Number(opt('scale').value) / 100) * PRINT_AREA.w;
        return { w, h: design ? (w * design.height) / design.width : 0 };
    };

    const draw = (forExport = false) => {
        ctx.clearRect(0, 0, W, H);
        if (opt('background').value === 'white' || (forExport && opt('background').value === 'white')) { ctx.fillStyle = '#ffffff'; ctx.fillRect(0, 0, W, H); }
        const color = opt('color').value;
        ctx.save();
        ctx.fillStyle = color;
        ctx.fill(shirt);
        ctx.clip(shirt);
        if (design) {
            const { w, h } = size();
            ctx.drawImage(design.source, pos.x - w / 2, pos.y - h / 2, w, h);
        }
        // Soft shading so the shirt doesn't look like a flat sticker.
        const g = ctx.createLinearGradient(0, 0, W, 0);
        g.addColorStop(0, 'rgba(0,0,0,0.18)'); g.addColorStop(0.22, 'rgba(0,0,0,0.02)');
        g.addColorStop(0.78, 'rgba(0,0,0,0.02)'); g.addColorStop(1, 'rgba(0,0,0,0.18)');
        ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
        ctx.fillStyle = 'rgba(0,0,0,0.12)'; ctx.fill(new Path2D(NECK));
        ctx.restore();
        ctx.lineWidth = 3; ctx.strokeStyle = 'rgba(0,0,0,0.35)'; ctx.stroke(shirt);
        if (!forExport && opt('guide').checked) {
            ctx.setLineDash([10, 8]); ctx.lineWidth = 2; ctx.strokeStyle = 'rgba(127,127,127,0.9)';
            ctx.strokeRect(PRINT_AREA.x, PRINT_AREA.y, PRINT_AREA.w, PRINT_AREA.h); ctx.setLineDash([]);
        }
    };

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        try {
            design = await loadImage(file);
            name = baseName(file.name);
            pos = { x: PRINT_AREA.x + PRINT_AREA.w / 2, y: PRINT_AREA.y + Math.min(PRINT_AREA.h / 2, size().h / 2 + 30) };
            draw();
        } catch (error) { showError(root, error.message); }
    });

    // Drag the design to move it.
    let drag = null;
    const toCanvas = (e) => { const r = canvas.getBoundingClientRect(); return { x: ((e.clientX - r.left) / r.width) * W, y: ((e.clientY - r.top) / r.height) * H }; };
    canvas.addEventListener('pointerdown', (e) => { if (!design) return; drag = { start: toCanvas(e), from: { ...pos } }; canvas.setPointerCapture(e.pointerId); });
    canvas.addEventListener('pointermove', (e) => {
        if (!drag) return;
        const p = toCanvas(e);
        pos = { x: drag.from.x + p.x - drag.start.x, y: drag.from.y + p.y - drag.start.y };
        draw();
    });
    canvas.addEventListener('pointerup', () => { drag = null; });
    form.addEventListener('input', () => draw());
    $('[data-center]', root).addEventListener('click', () => { pos.x = PRINT_AREA.x + PRINT_AREA.w / 2; draw(); });

    $('[data-download]', root).addEventListener('click', async () => {
        if (!design || !(await gate(root))) { if (!design) showError(root, 'Add your design first.'); return; }
        draw(true);
        const blob = await canvasToBlob(canvas, 'image/png');
        draw();
        download(blob, `${name}-shirt-mockup.png`);
    });
    draw();
}
