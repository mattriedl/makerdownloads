// Turn traced outlines into SVG and DXF files.
import { buildDxf, layerName } from './dxf.js';

const MM_PER_IN = 25.4;
export const hex = ([r, g, b]) => `#${[r, g, b].map((v) => v.toString(16).padStart(2, '0')).join('')}`;

/**
 * layers: [{ color: [r,g,b], shapes: [{ d, outer, holes }] }] in traced pixel coordinates.
 * size: { width, height } of the traced image in pixels.
 * out: null to keep pixel units, or { width, unit: 'mm' | 'in' } for a real-world size.
 * extra: optional SVG markup added after the artwork (in traced pixel coordinates).
 */
export function layersToSvg(layers, size, out = null, { fill = null, extra = '' } = {}) {
    const vb = `0 0 ${size.width} ${size.height}`;
    let dims;
    if (out && out.width > 0) {
        const h = (out.width * size.height) / size.width;
        dims = `width="${round(out.width, 3)}${out.unit}" height="${round(h, 3)}${out.unit}"`;
    } else {
        dims = `width="${size.width}" height="${size.height}"`;
    }
    const groups = layers.map((layer, i) => {
        const paths = layer.shapes.map((s) => `<path d="${s.d}"/>`).join('');
        return `<g id="layer-${i + 1}" fill="${fill ?? hex(layer.color)}" fill-rule="evenodd">${paths}</g>`;
    }).join('\n');
    return `<?xml version="1.0" encoding="UTF-8"?>\n<svg xmlns="http://www.w3.org/2000/svg" ${dims} viewBox="${vb}">\n${groups}${extra ? `\n${extra}` : ''}\n</svg>\n`;
}

/**
 * Same layers as a DXF, scaled so the artwork is `width` units wide, Y flipped (DXF Y points up).
 * extraShapes: more outlines in traced pixel coordinates ({ points, closed } or { circle }).
 */
export function layersToDxf(layers, size, { width, unit = 'mm', extraShapes = [], names = null }) {
    const s = width / size.width;
    const H = size.height;
    const tx = ([x, y]) => [x * s, (H - y) * s];
    const shapes = [];
    layers.forEach((layer, i) => {
        const name = names?.[i] ?? layerName(`COLOR_${i + 1}_${hex(layer.color).slice(1)}`);
        for (const shape of layer.shapes) {
            shapes.push({ layer: name, points: shape.outer.map(tx), closed: true });
            for (const hole of shape.holes) shapes.push({ layer: name, points: hole.map(tx), closed: true });
        }
    });
    for (const e of extraShapes) {
        if (e.circle) shapes.push({ layer: e.layer || 'MARKS', circle: [e.circle[0] * s, (H - e.circle[1]) * s, e.circle[2] * s] });
        else shapes.push({ layer: e.layer || 'MARKS', points: e.points.map(tx), closed: e.closed });
    }
    return buildDxf(shapes, { units: unit }).text;
}

export function countNodes(layers) {
    let paths = 0; let nodes = 0;
    for (const l of layers) for (const s of l.shapes) {
        paths += 1 + s.holes.length;
        nodes += s.outer.length + s.holes.reduce((n, h) => n + h.length, 0);
    }
    return { paths, nodes };
}

export const toMm = (value, unit) => (unit === 'in' ? value * MM_PER_IN : value);
export const round = (v, p = 2) => Math.round(v * 10 ** p) / 10 ** p;
