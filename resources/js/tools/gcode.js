// G-code viewer: see a 3D print layer by layer, or a CNC toolpath from above, before running it.
import { $, setupDropzone, showError } from './common.js';
import { parseGcode } from './gcodeparse.js';

export default function init(root) {
    const canvas = $('[data-preview]', root);
    const slider = $('[name=layer]', root);
    const label = $('[data-layer-label]', root);
    const stats = $('[data-stats]', root);
    const travel = $('[name=travel]', root);
    let data = null;

    const draw = () => {
        if (!data) return;
        const b = data.stats.bounds;
        const ratio = window.devicePixelRatio || 1;
        const cw = canvas.clientWidth || 600;
        const ch = Math.min(560, Math.max(240, (cw * (b.maxY - b.minY)) / ((b.maxX - b.minX) || 1)));
        canvas.width = cw * ratio; canvas.height = ch * ratio; canvas.style.height = `${ch}px`;
        const ctx = canvas.getContext('2d');
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.fillStyle = '#f8fafc'; ctx.fillRect(0, 0, cw, ch);
        const pad = 12;
        const s = Math.min((cw - 2 * pad) / ((b.maxX - b.minX) || 1), (ch - 2 * pad) / ((b.maxY - b.minY) || 1));
        const ox = (cw - (b.maxX - b.minX) * s) / 2; const oy = (ch - (b.maxY - b.minY) * s) / 2;
        const X = (v) => ox + (v - b.minX) * s; const Y = (v) => ch - (oy + (v - b.minY) * s); // Y up, like the machine
        const seg = data.segments;
        const printing = data.stats.hasE;
        const layerZ = printing ? data.layers[Number(slider.value)] : Infinity;
        const zRange = (b.maxZ - b.minZ) || 1;
        ctx.lineWidth = 1;
        for (let i = 0; i < seg.length; i += 7) {
            const z2 = seg[i + 5];
            const kind = seg[i + 6];
            if (printing && z2 > layerZ + 1e-6) continue;
            if (kind === 0 && !travel.checked) continue;
            if (kind === 0) ctx.strokeStyle = 'rgba(148,163,184,0.5)';
            else if (printing) ctx.strokeStyle = Math.abs(z2 - layerZ) < 1e-6 ? '#ea580c' : 'rgba(37,99,235,0.18)';
            else { const t = (z2 - b.minZ) / zRange; ctx.strokeStyle = `hsl(${210 - 190 * (1 - t)} 80% 45%)`; } // deeper cuts shift from blue to red
            ctx.beginPath(); ctx.moveTo(X(seg[i]), Y(seg[i + 1])); ctx.lineTo(X(seg[i + 3]), Y(seg[i + 4])); ctx.stroke();
        }
        label.textContent = printing ? `Layer ${Number(slider.value) + 1} of ${data.layers.length} (Z ${layerZ} mm)` : '';
    };

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        try {
            if (file.size > 150 * 1024 * 1024) throw new Error('That file is over 150 MB, too big to open in a browser tab.');
            data = parseGcode(await file.text());
            if (!data.stats.bounds) throw new Error('No cutting or printing moves found in that file.');
            const b = data.stats.bounds; const f = (v) => v.toFixed(1);
            const printing = data.stats.hasE;
            root.querySelectorAll('[data-print-only]').forEach((el) => { el.hidden = !printing; });
            slider.max = Math.max(0, data.layers.length - 1);
            slider.value = slider.max;
            const lines = [
                `Work area used: X ${f(b.minX)} to ${f(b.maxX)}, Y ${f(b.minY)} to ${f(b.maxY)}, Z ${f(b.minZ)} to ${f(b.maxZ)} mm.`,
                `${data.stats.moves.toLocaleString()} moves.`,
                printing
                    ? `${data.layers.length.toLocaleString()} layers, ${(data.stats.filament / 1000).toFixed(2)} m of filament pushed (from the E values).`
                    : 'No extrusion found, so it\'s shown as a CNC or laser toolpath: blue for shallow moves, red for the deepest.',
            ];
            stats.replaceChildren(...lines.map((t) => { const li = document.createElement('li'); li.textContent = t; return li; }));
            root.querySelector('[data-workspace]').hidden = false;
            draw();
        } catch (error) { showError(root, error.message); }
    });
    slider.addEventListener('input', draw);
    travel.addEventListener('change', draw);
    window.addEventListener('resize', draw);
}
