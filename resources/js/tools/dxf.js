// Minimal DXF writer (AutoCAD R12 / AC1009 ASCII): polylines and circles on named layers.
// R12 is the version laser, plasma, CNC and CAD programs import most reliably.

const fmt = (n) => {
    const v = Math.round(n * 10000) / 10000;
    return Object.is(v, -0) ? '0' : String(v);
};

/**
 * shapes: [{ layer, points: [[x, y], ...], closed }] or [{ layer, circle: [cx, cy, r] }]
 * Coordinates are already in the output unit with Y pointing up.
 * units: 'mm' | 'in'
 */
export function buildDxf(shapes, { units = 'mm', layerColors = {} } = {}) {
    const out = [];
    const pair = (code, value) => out.push(String(code), String(value));

    let minX = Infinity; let minY = Infinity; let maxX = -Infinity; let maxY = -Infinity;
    const grow = (x, y) => { minX = Math.min(minX, x); minY = Math.min(minY, y); maxX = Math.max(maxX, x); maxY = Math.max(maxY, y); };
    for (const s of shapes) {
        if (s.circle) { grow(s.circle[0] - s.circle[2], s.circle[1] - s.circle[2]); grow(s.circle[0] + s.circle[2], s.circle[1] + s.circle[2]); }
        else s.points.forEach(([x, y]) => grow(x, y));
    }
    if (!Number.isFinite(minX)) { minX = minY = maxX = maxY = 0; }

    const layers = [...new Set(shapes.map((s) => s.layer || '0'))];
    if (!layers.includes('0')) layers.unshift('0');

    pair(0, 'SECTION'); pair(2, 'HEADER');
    pair(9, '$ACADVER'); pair(1, 'AC1009');
    pair(9, '$INSUNITS'); pair(70, units === 'in' ? 1 : 4);
    pair(9, '$MEASUREMENT'); pair(70, units === 'in' ? 0 : 1);
    pair(9, '$EXTMIN'); pair(10, fmt(minX)); pair(20, fmt(minY)); pair(30, 0);
    pair(9, '$EXTMAX'); pair(10, fmt(maxX)); pair(20, fmt(maxY)); pair(30, 0);
    pair(0, 'ENDSEC');

    pair(0, 'SECTION'); pair(2, 'TABLES');
    pair(0, 'TABLE'); pair(2, 'LTYPE'); pair(70, 1);
    pair(0, 'LTYPE'); pair(2, 'CONTINUOUS'); pair(70, 0); pair(3, 'Solid line'); pair(72, 65); pair(73, 0); pair(40, 0);
    pair(0, 'ENDTAB');
    pair(0, 'TABLE'); pair(2, 'LAYER'); pair(70, layers.length);
    layers.forEach((name, i) => {
        pair(0, 'LAYER'); pair(2, name); pair(70, 0); pair(62, layerColors[name] ?? (name === '0' ? 7 : (i % 6) + 1)); pair(6, 'CONTINUOUS');
    });
    pair(0, 'ENDTAB');
    pair(0, 'ENDSEC');

    pair(0, 'SECTION'); pair(2, 'ENTITIES');
    for (const s of shapes) {
        const layer = s.layer || '0';
        if (s.circle) {
            pair(0, 'CIRCLE'); pair(8, layer);
            pair(10, fmt(s.circle[0])); pair(20, fmt(s.circle[1])); pair(30, 0); pair(40, fmt(s.circle[2]));
            continue;
        }
        let pts = s.points;
        if (pts.length < 2) continue;
        // A closed shape's last point repeats its first; the closed flag draws that edge already.
        const first = pts[0]; const last = pts[pts.length - 1];
        if (s.closed && pts.length > 2 && Math.hypot(first[0] - last[0], first[1] - last[1]) < 1e-6) pts = pts.slice(0, -1);
        pair(0, 'POLYLINE'); pair(8, layer); pair(66, 1); pair(10, 0); pair(20, 0); pair(30, 0); pair(70, s.closed ? 1 : 0);
        for (const [x, y] of pts) {
            pair(0, 'VERTEX'); pair(8, layer); pair(10, fmt(x)); pair(20, fmt(y)); pair(30, 0);
        }
        pair(0, 'SEQEND'); pair(8, layer);
    }
    pair(0, 'ENDSEC');
    pair(0, 'EOF');

    return { text: out.join('\r\n') + '\r\n', width: maxX - minX, height: maxY - minY };
}

/** Layer names may only use letters, digits, - and _ in R12. */
export function layerName(text, fallback = 'CUT') {
    const name = String(text).toUpperCase().replace(/[^A-Z0-9_-]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 31);
    return name || fallback;
}
