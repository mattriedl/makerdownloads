// Finger-joint box geometry. Panels are drawn at their outer size with notches where the
// neighbouring panel's fingers go. The bottom (and lid) own the corners.

/** Odd finger count (at least 3) closest to length / target. */
export function fingerCount(length, target) {
    let n = Math.max(3, Math.round(length / Math.max(0.1, target)));
    if (n % 2 === 0) n += (length / n > target ? -1 : 1);
    return Math.max(3, n);
}

/**
 * One panel outline. edges: 4 entries, clockwise from the top edge:
 *   { type: 'tabs' | 'slots' | 'flat', n }. 'tabs' keeps the even segments at the edge,
 *   'slots' recesses them by the material thickness.
 * kerf widens every finger that stays at the edge by `kerf` (half on each side).
 */
export function panel(width, height, edges, t, kerf = 0) {
    const corners = [[0, 0], [width, 0], [width, height], [0, height]];
    const dirs = [[1, 0], [0, 1], [-1, 0], [0, -1]];
    const lengths = [width, height, width, height];
    const recess = edges.map((e) => {
        if (e.type === 'flat') return [0];
        return Array.from({ length: e.n }, (_, j) => (e.type === 'tabs' ? j % 2 : (j + 1) % 2));
    });
    const pts = [];
    for (let i = 0; i < 4; i++) {
        const [sx, sy] = corners[i];
        const u = dirs[i];
        const v = dirs[(i + 1) % 4]; // inward normal = the next edge's direction
        const r = recess[i];
        const prevLast = recess[(i + 3) % 4].at(-1);
        const L = lengths[i];
        const seg = L / r.length;
        const at = (pos, off) => [sx + u[0] * pos + v[0] * off, sy + u[1] * pos + v[1] * off];
        pts.push(at(prevLast * t, r[0] * t));
        for (let j = 0; j < r.length - 1; j++) {
            if (r[j] === r[j + 1]) continue;
            // A finger at the edge (recess 0) grows by the kerf: shift the step into the notch side.
            const pos = (j + 1) * seg + (r[j] === 0 ? kerf / 2 : -kerf / 2);
            pts.push(at(pos, r[j] * t));
            pts.push(at(pos, r[j + 1] * t));
        }
        // The end corner is the next edge's start point, added on its turn.
    }
    return pts;
}

/**
 * All panels of a box. dims are outer sizes in mm. Returns [{ name, width, height, points }].
 */
export function boxPanels({ width: W, depth: D, height: H, thickness: t, finger, kerf = 0, lid = true }) {
    const nW = fingerCount(W, finger); const nD = fingerCount(D, finger); const nH = fingerCount(H, finger);
    const top = (n) => (lid ? { type: 'slots', n } : { type: 'flat' });
    const list = [
        ['Front', W, H, [top(nW), { type: 'tabs', n: nH }, { type: 'slots', n: nW }, { type: 'tabs', n: nH }]],
        ['Back', W, H, [top(nW), { type: 'tabs', n: nH }, { type: 'slots', n: nW }, { type: 'tabs', n: nH }]],
        ['Left side', D, H, [top(nD), { type: 'slots', n: nH }, { type: 'slots', n: nD }, { type: 'slots', n: nH }]],
        ['Right side', D, H, [top(nD), { type: 'slots', n: nH }, { type: 'slots', n: nD }, { type: 'slots', n: nH }]],
        ['Bottom', W, D, [{ type: 'tabs', n: nW }, { type: 'tabs', n: nD }, { type: 'tabs', n: nW }, { type: 'tabs', n: nD }]],
    ];
    if (lid) list.push(['Lid', W, D, [{ type: 'tabs', n: nW }, { type: 'tabs', n: nD }, { type: 'tabs', n: nW }, { type: 'tabs', n: nD }]]);
    return list.map(([name, w, h, edges]) => ({ name, width: w, height: h, points: panel(w, h, edges, t, kerf) }));
}

/** Lay panels out in rows of two with a gap. */
export function layout(panels, gap = 5) {
    const out = [];
    let y = 0;
    for (let i = 0; i < panels.length; i += 2) {
        const row = panels.slice(i, i + 2);
        let x = 0;
        for (const p of row) {
            out.push({ ...p, points: p.points.map(([px, py]) => [px + x, py + y]) });
            x += p.width + gap;
        }
        y += Math.max(...row.map((p) => p.height)) + gap;
    }
    return out;
}
