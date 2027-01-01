// Text to SVG: turns text in a choice of open-licence fonts into cut-ready outlines (SVG or DXF),
// with an option to weld overlapping script letters into one shape.
import { $, debounce, download, showError } from './common.js';
import { gate } from './gate.js';
import { parse as parseFont } from './vendor/opentype.min.mjs';
import { pathToPolylines } from './svgshapes.js';
import { shapesToDxf } from './cutfile.js';
import { layersToDxf, layersToSvg, round } from './vector.js';

const SIZE = 200; // working font size in px units
const fonts = new Map();

async function getFont(name) {
    if (!fonts.has(name)) {
        fonts.set(name, fetch(`/fonts/tools/${name}.woff`).then((r) => {
            if (!r.ok) throw new Error('The font could not be loaded. Please try again.');
            return r.arrayBuffer();
        }).then((buf) => parseFont(buf)));
    }
    return fonts.get(name);
}

export default function init(root) {
    const form = $('[data-options]', root);
    const preview = $('[data-preview]', root);
    const info = $('[data-info]', root);
    const opt = (n) => form.elements[n];
    root.querySelector('[data-loading]')?.remove();
    const worker = new Worker(new URL('./trace-worker.js', import.meta.url), { type: 'module' });
    let current = null; // { d, box } or { layers, size } when welded
    let job = 0;

    const layout = (font) => {
        const lines = opt('text').value.replace(/\r/g, '').split('\n').filter((l, i, a) => l.trim() || a.length === 1);
        const spacing = (Number(opt('spacing').value) / 100) * SIZE;
        const lineHeight = (Number(opt('lineHeight').value) / 100) * SIZE;
        const widths = lines.map((l) => font.getAdvanceWidth(l, SIZE, { kerning: true }) + Math.max(0, [...l].length - 1) * spacing);
        const maxW = Math.max(...widths, 1);
        const align = opt('align').value;
        let d = '';
        lines.forEach((line, i) => {
            const offset = align === 'center' ? (maxW - widths[i]) / 2 : align === 'right' ? maxW - widths[i] : 0;
            // Lay out letter by letter so extra spacing works with every font.
            let x = offset;
            const glyphs = font.stringToGlyphs(line);
            glyphs.forEach((g, k) => {
                d += g.getPath(x, i * lineHeight, SIZE).toPathData(2);
                x += (g.advanceWidth * SIZE) / font.unitsPerEm + spacing;
                if (k < glyphs.length - 1) x += (font.getKerningValue(g, glyphs[k + 1]) * SIZE) / font.unitsPerEm;
            });
        });
        return d;
    };

    const bbox = (d) => {
        let minX = Infinity; let minY = Infinity; let maxX = -Infinity; let maxY = -Infinity;
        for (const sp of pathToPolylines(d, 0.5)) for (const [x, y] of sp.points) {
            minX = Math.min(minX, x); minY = Math.min(minY, y); maxX = Math.max(maxX, x); maxY = Math.max(maxY, y);
        }
        return Number.isFinite(minX) ? { minX, minY, width: maxX - minX, height: maxY - minY } : null;
    };

    const outSize = () => ({ width: Number(opt('outWidth').value), unit: opt('outUnit').value });

    const render = async () => {
        showError(root, '');
        const mine = ++job;
        let font;
        try { font = await getFont(opt('font').value); } catch (e) { showError(root, e.message); return; }
        if (mine !== job) return;
        const d = layout(font);
        const box = bbox(d);
        if (!box) { preview.innerHTML = ''; info.textContent = 'Type some text to see it here.'; current = null; return; }
        const pad = SIZE * 0.05;
        const vb = [box.minX - pad, box.minY - pad, box.width + 2 * pad, box.height + 2 * pad];
        preview.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${vb.map((v) => round(v)).join(' ')}"><path d="${d}" fill="#111827" fill-rule="nonzero"/></svg>`;
        const s = outSize();
        info.textContent = s.width > 0 ? `${s.width} × ${round((s.width * box.height) / box.width, 2)} ${s.unit}` : '';
        current = { d, box };
        const missing = [...opt('text').value.replace(/\s/g, '')].filter((ch) => font.charToGlyphIndex(ch) === 0);
        if (missing.length) showError(root, `This font has no ${[...new Set(missing)].join(' ')}; those characters are left out.`);
    };
    const renderSoon = debounce(render, 200);

    /** Weld: draw the letters big, then trace the combined shape so overlaps become one outline. */
    const weld = () => new Promise((resolve, reject) => {
        const { d, box } = current;
        const scale = Math.min(6, 2400 / Math.max(box.width, box.height));
        const margin = 10;
        const canvas = document.createElement('canvas');
        canvas.width = Math.ceil(box.width * scale + margin * 2); canvas.height = Math.ceil(box.height * scale + margin * 2);
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.setTransform(scale, 0, 0, scale, margin - box.minX * scale, margin - box.minY * scale);
        ctx.fillStyle = '#000'; ctx.fill(new Path2D(d), 'nonzero');
        const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height).data;
        const id = Date.now();
        worker.onmessage = (e) => (e.data.error ? reject(new Error(e.data.error)) : resolve(e.data));
        worker.postMessage({ id, width: canvas.width, height: canvas.height, pixels: pixels.buffer, mode: 'bw', settings: { threshold: 128, speckle: 4, smoothing: 0.5, blur: 0 } }, [pixels.buffer]);
    });

    const output = async (type) => {
        if (!current || !(await gate(root))) return;
        const s = outSize();
        if (!(s.width > 0)) { showError(root, 'Enter the finished width first.'); return; }
        const name = `text-${opt('font').value}`;
        if (opt('weld').checked) {
            const traced = await weld();
            if (type === 'svg') download(new Blob([layersToSvg(traced.layers, traced, s, { fill: '#000000' })], { type: 'image/svg+xml' }), `${name}.svg`);
            else download(new Blob([layersToDxf(traced.layers, traced, { width: s.width, unit: s.unit, names: ['TEXT'] })], { type: 'application/dxf' }), `${name}.dxf`);
            return;
        }
        const { d, box } = current;
        if (type === 'svg') {
            const h = (s.width * box.height) / box.width;
            const svg = `<?xml version="1.0" encoding="UTF-8"?>\n<svg xmlns="http://www.w3.org/2000/svg" width="${s.width}${s.unit}" height="${round(h, 3)}${s.unit}" viewBox="${round(box.minX)} ${round(box.minY)} ${round(box.width)} ${round(box.height)}">\n<path d="${d}" fill="#000000"/>\n</svg>\n`;
            download(new Blob([svg], { type: 'image/svg+xml' }), `${name}.svg`);
        } else {
            const k = (s.unit === 'in' ? s.width * 25.4 : s.width) / box.width; // px -> mm
            const shapes = pathToPolylines(d, 0.02 / k).map((p) => ({ points: p.points.map(([x, y]) => [x * k, y * k]), closed: p.closed, layer: 'TEXT' }));
            download(new Blob([shapesToDxf(shapes, { unit: s.unit })], { type: 'application/dxf' }), `${name}.dxf`);
        }
    };

    form.addEventListener('input', (e) => { if (!['outWidth'].includes(e.target.name)) renderSoon(); else render(); });
    opt('outUnit').addEventListener('change', () => {
        const w = Number(opt('outWidth').value) || 0;
        opt('outWidth').value = opt('outUnit').value === 'in' ? round(w / 25.4, 2) : round(w * 25.4, 1);
        render();
    });
    $('[data-download-svg]', root).addEventListener('click', () => output('svg').catch((e) => showError(root, e.message)));
    $('[data-download-dxf]', root).addEventListener('click', () => output('dxf').catch((e) => showError(root, e.message)));
    render();
}
