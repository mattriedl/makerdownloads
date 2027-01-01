// Shared by the tracing workers: turn imagetracer's output into outlines (points for DXF,
// path data with real curves for SVG).
import tracer from './vendor/imagetracer.js';

export function traceOptions(s) {
    const smooth = s.smoothing ?? 1; // higher = fewer, smoother curves
    return { ltres: smooth, qtres: smooth, pathomit: s.speckle ?? 8, rightangleenhance: true, linefilter: false, scale: 1, roundcoords: 2 };
}

/** Trace a black/white mask (1 = artwork). Returns the artwork's shapes. */
export function traceMask(mask, width, height, settings) {
    const data = new Uint8ClampedArray(width * height * 4);
    for (let i = 0; i < mask.length; i++) {
        const v = mask[i] ? 0 : 255;
        data[i * 4] = data[i * 4 + 1] = data[i * 4 + 2] = v;
        data[i * 4 + 3] = 255;
    }
    const traced = tracer.imagedataToTracedata({ width, height, data }, {
        ...traceOptions(settings),
        numberofcolors: 2,
        colorsampling: 0,
        colorquantcycles: 1,
        pal: [{ r: 0, g: 0, b: 0, a: 255 }, { r: 255, g: 255, b: 255, a: 255 }],
    });
    return collect(traced, (c) => c.r === 0)[0]?.shapes ?? [];
}

/** Keep the wanted layers and turn each path's line/curve segments into points. */
export function collect(tracedata, keep) {
    const layers = [];
    tracedata.layers.forEach((layer, l) => {
        const c = tracedata.palette[l];
        if (!keep(c)) return;
        const shapes = [];
        layer.forEach((path) => {
            if (path.isholepath || !path.segments.length) return;
            const holes = path.holechildren.map((h) => layer[h].segments).filter((segs) => segs.length > 1);
            shapes.push({
                outer: segmentsToPoints(path.segments),
                holes: holes.map(segmentsToPoints),
                // SVG keeps the real curves; holes are cut out with fill-rule="evenodd".
                d: [path.segments, ...holes].map(segmentsToD).join(''),
            });
        });
        if (shapes.length) layers.push({ color: [c.r, c.g, c.b], shapes });
    });
    return layers;
}

const r2 = (v) => Math.round(v * 100) / 100;

function segmentsToD(segments) {
    let d = `M${r2(segments[0].x1)} ${r2(segments[0].y1)}`;
    for (const s of segments) {
        d += s.type === 'Q' ? `Q${r2(s.x2)} ${r2(s.y2)} ${r2(s.x3)} ${r2(s.y3)}` : `L${r2(s.x2)} ${r2(s.y2)}`;
    }
    return `${d}Z`;
}

function segmentsToPoints(segments) {
    const pts = [[segments[0].x1, segments[0].y1]];
    for (const s of segments) {
        if (s.type === 'Q') {
            // Quadratic curve: a few straight pieces, more for long curves.
            const len = Math.hypot(s.x2 - s.x1, s.y2 - s.y1) + Math.hypot(s.x3 - s.x2, s.y3 - s.y2);
            const n = Math.max(2, Math.min(16, Math.ceil(len / 2)));
            for (let i = 1; i <= n; i++) {
                const t = i / n; const u = 1 - t;
                pts.push([u * u * s.x1 + 2 * u * t * s.x2 + t * t * s.x3, u * u * s.y1 + 2 * u * t * s.y2 + t * t * s.y3]);
            }
        } else {
            pts.push([s.x2, s.y2]);
        }
    }
    return pts;
}
