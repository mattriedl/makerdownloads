// Layered stencil maker: splits a picture into tone layers, cleans them up, holds loose pieces
// ("islands") with bridges, and traces every layer. Runs off the main thread.
//
// Input:  { id, width, height, pixels (RGBA), settings }
//   settings: { tones, balance: 'even'|'balanced', detail, style: 'stencil'|'stack', bridges, bridgePx,
//               speckle, smoothing, invert }
// Output: { id, width, height, base: [r,g,b], layers: [{ color, shapes, islands, bridges, coverage }] }
//   Layer 1 is the lightest stencil; the base coat (or base piece) is the whole area in `base` color.

import { traceMask } from './trace-shared.js';

self.onmessage = (event) => {
    const { id, width, height, pixels, settings } = event.data;
    try {
        self.postMessage({ id, width, height, ...makeLayers(new Uint8ClampedArray(pixels), width, height, settings) });
    } catch (error) {
        self.postMessage({ id, error: String(error?.message || error) });
    }
};

function makeLayers(d, w, h, s) {
    const n = w * h;
    const grey = new Float32Array(n);
    for (let i = 0; i < n; i++) {
        const a = d[i * 4 + 3] / 255;
        const g = (0.299 * d[i * 4] + 0.587 * d[i * 4 + 1] + 0.114 * d[i * 4 + 2]) * a + 255 * (1 - a);
        grey[i] = s.invert ? 255 - g : g;
    }
    blur(grey, w, h, Math.round(s.detail ?? 2));

    const tones = Math.max(2, Math.min(8, s.tones || 3));
    const cuts = thresholds(grey, tones, s.balance); // light -> dark, length tones-1

    // Paint colors: the average color of each tone band (band 0 = lightest = base coat).
    const sums = Array.from({ length: tones }, () => [0, 0, 0, 0]);
    for (let i = 0; i < n; i++) {
        let band = 0;
        while (band < cuts.length && grey[i] < cuts[band]) band++;
        const a = d[i * 4 + 3] / 255;
        sums[band][0] += d[i * 4] * a + 255 * (1 - a);
        sums[band][1] += d[i * 4 + 1] * a + 255 * (1 - a);
        sums[band][2] += d[i * 4 + 2] * a + 255 * (1 - a);
        sums[band][3]++;
    }
    const colors = sums.map((c, i) => (c[3] ? [0, 1, 2].map((k) => Math.round(c[k] / c[3])) : fallbackGrey(i, tones)));

    const speckle = Math.max(0, s.speckle ?? 30);
    const layers = [];
    for (let k = 0; k < cuts.length; k++) {
        // Each stencil opens everything at this tone and darker, so later (darker) coats sit on top.
        const mask = new Uint8Array(n);
        for (let i = 0; i < n; i++) mask[i] = grey[i] < cuts[k] ? 1 : 0;
        removeSmall(mask, w, h, 1, speckle); // tiny openings
        removeSmall(mask, w, h, 0, speckle); // tiny specks of sheet inside openings

        let bridges = 0;
        let islandMask = null;
        if (s.style === 'stencil') {
            if (s.bridges) {
                // Bits of sheet too small to hold a bridge are opened up instead.
                const minArea = Math.max(speckle, Math.round(Math.PI * (s.bridgePx || 6) ** 2 * 1.5));
                openTinyIslands(mask, w, h, minArea);
                bridges = addBridges(mask, w, h, Math.max(1, s.bridgePx || 6));
            }
            islandMask = islands(mask, w, h);
        }
        let coverage = 0;
        for (let i = 0; i < n; i++) coverage += mask[i];

        const islandShapes = islandMask ? traceMask(islandMask, w, h, { smoothing: 1, speckle: 0 }) : [];
        layers.push({
            color: colors[k + 1],
            shapes: traceMask(mask, w, h, { smoothing: s.smoothing ?? 1, speckle: 4 }),
            islands: islandShapes,
            bridges,
            coverage: coverage / n,
        });
    }
    return { base: colors[0], layers };
}

function fallbackGrey(i, tones) {
    const v = Math.round(255 - (255 * i) / Math.max(1, tones - 1));
    return [v, v, v];
}

/** Grey levels that split the picture into `tones` bands, returned light to dark. */
function thresholds(grey, tones, balance) {
    const hist = new Float64Array(256);
    let lo = 255; let hi = 0;
    for (const g of grey) { const v = Math.max(0, Math.min(255, Math.round(g))); hist[v]++; if (v < lo) lo = v; if (v > hi) hi = v; }
    const cuts = [];
    if (balance === 'balanced') {
        // Equal share of the picture in each band.
        const total = grey.length;
        let acc = 0;
        const targets = [];
        for (let k = 1; k < tones; k++) targets.push((total * k) / tones);
        let t = 0;
        for (let v = 0; v < 256 && t < targets.length; v++) {
            acc += hist[v];
            while (t < targets.length && acc >= targets[t]) { cuts.push(v + 0.5); t++; }
        }
        cuts.reverse(); // light first
        // A picture that's mostly one shade (say a white background) can put several cuts on the
        // same value: keep every cut inside the picture's range and a useful step apart.
        const gap = Math.max(1, (hi - lo) / (tones * 3));
        for (let k = 0; k < cuts.length; k++) {
            let c = Math.min(cuts[k], hi - 0.5);
            if (k > 0) c = Math.min(c, cuts[k - 1] - gap);
            cuts[k] = Math.max(c, lo + 0.5);
        }
    } else {
        for (let k = tones - 1; k >= 1; k--) cuts.push(lo + ((hi - lo) * k) / tones);
    }
    return cuts;
}

function blur(a, w, h, r) {
    if (r < 1) return;
    const tmp = new Float32Array(a.length);
    for (let y = 0; y < h; y++) {
        let sum = 0; let cnt = 0;
        for (let x = -r; x < w; x++) {
            if (x + r < w) { sum += a[y * w + x + r]; cnt++; }
            if (x - r - 1 >= 0) { sum -= a[y * w + x - r - 1]; cnt--; }
            if (x >= 0) tmp[y * w + x] = sum / cnt;
        }
    }
    for (let x = 0; x < w; x++) {
        let sum = 0; let cnt = 0;
        for (let y = -r; y < h; y++) {
            if (y + r < h) { sum += tmp[(y + r) * w + x]; cnt++; }
            if (y - r - 1 >= 0) { sum -= tmp[(y - r - 1) * w + x]; cnt--; }
            if (y >= 0) a[y * w + x] = sum / cnt;
        }
    }
}

/**
 * Label 4-connected regions of `value` in mask. Returns { labels (Int32, -1 = other value), sizes, touchesEdge }.
 */
function label(mask, w, h, value) {
    const labels = new Int32Array(mask.length).fill(-1);
    const sizes = []; const touchesEdge = [];
    const stack = new Int32Array(mask.length);
    for (let start = 0; start < mask.length; start++) {
        if (mask[start] !== value || labels[start] !== -1) continue;
        const id = sizes.length;
        let top = 0; let size = 0; let edge = false;
        stack[top++] = start; labels[start] = id;
        while (top) {
            const p = stack[--top];
            size++;
            const x = p % w; const y = (p - x) / w;
            if (x === 0 || y === 0 || x === w - 1 || y === h - 1) edge = true;
            if (x > 0 && mask[p - 1] === value && labels[p - 1] === -1) { labels[p - 1] = id; stack[top++] = p - 1; }
            if (x < w - 1 && mask[p + 1] === value && labels[p + 1] === -1) { labels[p + 1] = id; stack[top++] = p + 1; }
            if (y > 0 && mask[p - w] === value && labels[p - w] === -1) { labels[p - w] = id; stack[top++] = p - w; }
            if (y < h - 1 && mask[p + w] === value && labels[p + w] === -1) { labels[p + w] = id; stack[top++] = p + w; }
        }
        sizes.push(size); touchesEdge.push(edge);
    }
    return { labels, sizes, touchesEdge };
}

/** Flip regions of `value` smaller than minArea to the other value. */
function removeSmall(mask, w, h, value, minArea) {
    if (minArea < 1) return;
    const { labels, sizes } = label(mask, w, h, value);
    for (let i = 0; i < mask.length; i++) if (labels[i] >= 0 && sizes[labels[i]] < minArea) mask[i] = 1 - value;
}

/** Sheet regions (mask 0) that don't reach the edge would fall out when the stencil is cut. */
function islands(mask, w, h) {
    const { labels, touchesEdge } = label(mask, w, h, 0);
    const out = new Uint8Array(mask.length);
    let any = false;
    for (let i = 0; i < mask.length; i++) if (labels[i] >= 0 && !touchesEdge[labels[i]]) { out[i] = 1; any = true; }
    return any ? out : null;
}

function openTinyIslands(mask, w, h, minArea) {
    const { labels, sizes, touchesEdge } = label(mask, w, h, 0);
    for (let i = 0; i < mask.length; i++) {
        const l = labels[i];
        if (l >= 0 && !touchesEdge[l] && sizes[l] < minArea) mask[i] = 1;
    }
}

/**
 * Connect every island to the sheet with a bridge of sheet across the shortest gap found.
 * One breadth-first search grows out from the attached sheet through the openings; whenever it
 * reaches an island, the path it took becomes a bridge and the island joins the attached sheet.
 */
function addBridges(mask, w, h, width) {
    const { labels, sizes, touchesEdge } = label(mask, w, h, 0);
    const count = sizes.length;
    const attached = touchesEdge.slice();
    if (attached.every(Boolean)) return 0;

    // Pixels of each sheet region, to seed the search from once a region is attached.
    const offsets = new Int32Array(count + 1);
    for (let i = 0; i < mask.length; i++) if (labels[i] >= 0) offsets[labels[i] + 1]++;
    for (let c = 0; c < count; c++) offsets[c + 1] += offsets[c];
    const members = new Int32Array(offsets[count]);
    const fill = offsets.slice(0, count);
    for (let i = 0; i < mask.length; i++) if (labels[i] >= 0) members[fill[labels[i]]++] = i;

    const parent = new Int32Array(mask.length).fill(-2); // -2 unvisited, -1 seed
    const queue = new Int32Array(mask.length);
    let head = 0; let tail = 0;
    const seedFrom = (c) => {
        for (let j = offsets[c]; j < offsets[c + 1]; j++) {
            const p = members[j];
            const x = p % w;
            for (const q of [x > 0 ? p - 1 : -1, x < w - 1 ? p + 1 : -1, p - w, p + w]) {
                if (q < 0 || q >= mask.length || mask[q] !== 1 || parent[q] !== -2) continue;
                parent[q] = -1;
                queue[tail++] = q;
            }
        }
    };
    for (let c = 0; c < count; c++) if (attached[c]) seedFrom(c);

    const bridge = new Uint8Array(mask.length);
    let bridges = 0;
    while (head < tail) {
        const p = queue[head++];
        const x = p % w;
        for (const q of [x > 0 ? p - 1 : -1, x < w - 1 ? p + 1 : -1, p - w, p + w]) {
            if (q < 0 || q >= mask.length) continue;
            if (mask[q] === 1) {
                if (parent[q] === -2) { parent[q] = p; queue[tail++] = q; }
                continue;
            }
            const c = labels[q];
            if (c < 0 || attached[c]) continue;
            // Reached a loose island: walk back to the attached sheet, marking the bridge.
            for (let r = p; r >= 0; r = parent[r]) bridge[r] = 1;
            attached[c] = true;
            bridges++;
            seedFrom(c);
        }
    }

    // Thicken the bridge lines to the chosen width and close them in the openings.
    const rad = Math.max(0.5, width / 2);
    const ri = Math.ceil(rad);
    for (let p = 0; p < mask.length; p++) {
        if (!bridge[p]) continue;
        const x0 = p % w; const y0 = (p - x0) / w;
        for (let dy = -ri; dy <= ri; dy++) for (let dx = -ri; dx <= ri; dx++) {
            if (dx * dx + dy * dy > rad * rad) continue;
            const x = x0 + dx; const y = y0 + dy;
            if (x >= 0 && y >= 0 && x < w && y < h) mask[y * w + x] = 0;
        }
    }
    return bridges;
}
