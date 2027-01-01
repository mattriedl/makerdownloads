// Traces an image into vector outlines off the main thread, so the page stays responsive.
// Input: { id, width, height, pixels (RGBA), mode: 'bw' | 'color', settings }
// Output: { id, width, height, layers: [{ color: [r,g,b], shapes: [{ outer, holes, d }] }] } (points and SVG path data)

import tracer from './vendor/imagetracer.js';
import { collect, traceOptions as common } from './trace-shared.js';

self.onmessage = (event) => {
    const { id, width, height, pixels, mode, settings } = event.data;
    try {
        const imgd = { width, height, data: new Uint8ClampedArray(pixels) };
        const layers = mode === 'color' ? traceColor(imgd, settings) : traceBlackWhite(imgd, settings);
        self.postMessage({ id, width, height, layers });
    } catch (error) {
        self.postMessage({ id, error: String(error?.message || error) });
    }
};

/** Transparent pixels count as white, so a logo on a clear background traces as the logo. */
function flattenOnWhite(d) {
    for (let i = 0; i < d.length; i += 4) {
        const a = d[i + 3] / 255;
        d[i] = d[i] * a + 255 * (1 - a);
        d[i + 1] = d[i + 1] * a + 255 * (1 - a);
        d[i + 2] = d[i + 2] * a + 255 * (1 - a);
        d[i + 3] = 255;
    }
}

function boxBlur(imgd, radius) {
    if (radius < 1) return;
    const { width: w, height: h, data } = imgd;
    const src = new Float32Array(w * h);
    for (let i = 0; i < w * h; i++) src[i] = data[i * 4];
    const tmp = new Float32Array(w * h);
    const r = Math.round(radius);
    for (let y = 0; y < h; y++) {
        let sum = 0; let n = 0;
        for (let x = -r; x < w; x++) {
            if (x + r < w) { sum += src[y * w + x + r]; n++; }
            if (x - r - 1 >= 0) { sum -= src[y * w + x - r - 1]; n--; }
            if (x >= 0) tmp[y * w + x] = sum / n;
        }
    }
    for (let x = 0; x < w; x++) {
        let sum = 0; let n = 0;
        for (let y = -r; y < h; y++) {
            if (y + r < h) { sum += tmp[(y + r) * w + x]; n++; }
            if (y - r - 1 >= 0) { sum -= tmp[(y - r - 1) * w + x]; n--; }
            if (y >= 0) { const v = sum / n; const i = (y * w + x) * 4; data[i] = data[i + 1] = data[i + 2] = v; }
        }
    }
}

function traceBlackWhite(imgd, s) {
    const d = imgd.data;
    flattenOnWhite(d);
    for (let i = 0; i < d.length; i += 4) {
        const grey = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
        d[i] = d[i + 1] = d[i + 2] = grey;
    }
    boxBlur(imgd, s.blur || 0);
    const threshold = s.threshold ?? 128;
    for (let i = 0; i < d.length; i += 4) {
        let dark = d[i] < threshold;
        if (s.invert) dark = !dark;
        d[i] = d[i + 1] = d[i + 2] = dark ? 0 : 255;
    }
    const data = tracer.imagedataToTracedata(imgd, {
        ...common(s),
        numberofcolors: 2,
        colorsampling: 0,
        colorquantcycles: 1,
        pal: [{ r: 0, g: 0, b: 0, a: 255 }, { r: 255, g: 255, b: 255, a: 255 }],
    });
    // Only the dark layer is artwork; the white layer is the background around it.
    return collect(data, (c) => c.r === 0);
}

function traceColor(imgd, s) {
    const data = tracer.imagedataToTracedata(imgd, {
        ...common(s),
        numberofcolors: s.colors || 6,
        colorsampling: 2,
        colorquantcycles: 3,
        mincolorratio: 0,
        blurradius: s.blur || 0,
        blurdelta: 20,
    });
    return collect(data, (c) => c.a >= 128 && !(s.dropWhite && c.r > 235 && c.g > 235 && c.b > 235));
}

