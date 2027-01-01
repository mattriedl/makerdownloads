// Cut files made from outlines in millimeters (y pointing down): SVG, DXF and a canvas preview.
import { buildDxf } from './dxf.js';

const r3 = (v) => Math.round(v * 1000) / 1000;

export function extent(shapes) {
    let minX = Infinity; let minY = Infinity; let maxX = -Infinity; let maxY = -Infinity;
    for (const s of shapes) for (const [x, y] of s.points) {
        minX = Math.min(minX, x); minY = Math.min(minY, y); maxX = Math.max(maxX, x); maxY = Math.max(maxY, y);
    }
    return Number.isFinite(minX) ? { minX, minY, maxX, maxY, width: maxX - minX, height: maxY - minY } : { minX: 0, minY: 0, maxX: 0, maxY: 0, width: 0, height: 0 };
}

/** shapes: [{ points: [[x,y]...], closed, color? }] in mm. Lines are hairlines, the usual cut-line style. */
export function shapesToSvg(shapes, { margin = 2, title = '' } = {}) {
    const e = extent(shapes);
    const w = e.width + margin * 2; const h = e.height + margin * 2;
    const ox = margin - e.minX; const oy = margin - e.minY;
    const body = shapes.map((s) => {
        const pts = s.points.map(([x, y]) => `${r3(x + ox)},${r3(y + oy)}`).join(' ');
        return `<${s.closed ? 'polygon' : 'polyline'} points="${pts}" stroke="${s.color || '#000000'}"/>`;
    }).join('\n');
    return `<?xml version="1.0" encoding="UTF-8"?>\n<svg xmlns="http://www.w3.org/2000/svg" width="${r3(w)}mm" height="${r3(h)}mm" viewBox="0 0 ${r3(w)} ${r3(h)}">\n`
        + (title ? `<title>${title.replace(/[<&]/g, '')}</title>\n` : '')
        + `<g fill="none" stroke-width="0.1">\n${body}\n</g>\n</svg>\n`;
}

export function shapesToDxf(shapes, { unit = 'mm' } = {}) {
    const e = extent(shapes);
    const f = unit === 'in' ? 1 / 25.4 : 1;
    return buildDxf(shapes.map((s) => ({
        layer: s.layer || 'CUT',
        points: s.points.map(([x, y]) => [(x - e.minX) * f, (e.maxY - y) * f]),
        closed: s.closed,
    })), { units: unit }).text;
}

export function drawShapes(canvas, shapes, { maxHeight = 480 } = {}) {
    const e = extent(shapes);
    const ratio = window.devicePixelRatio || 1;
    const cw = canvas.clientWidth || 600;
    const ch = Math.max(120, Math.min(maxHeight, (cw * e.height) / (e.width || 1) + 20));
    canvas.width = cw * ratio; canvas.height = ch * ratio; canvas.style.height = `${ch}px`;
    const ctx = canvas.getContext('2d');
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.clearRect(0, 0, cw, ch);
    const pad = 10;
    const s = Math.min((cw - pad * 2) / (e.width || 1), (ch - pad * 2) / (e.height || 1));
    const ox = (cw - e.width * s) / 2 - e.minX * s; const oy = (ch - e.height * s) / 2 - e.minY * s;
    ctx.lineWidth = 1;
    for (const sh of shapes) {
        ctx.strokeStyle = sh.color || '#111827';
        ctx.beginPath();
        sh.points.forEach(([x, y], i) => ctx[i ? 'lineTo' : 'moveTo'](ox + x * s, oy + y * s));
        if (sh.closed) ctx.closePath();
        ctx.stroke();
    }
}

export const rect = (x, y, w, h) => ({ points: [[x, y], [x + w, y], [x + w, y + h], [x, y + h]], closed: true });
export const translate = (shape, dx, dy) => ({ ...shape, points: shape.points.map(([x, y]) => [x + dx, y + dy]) });
