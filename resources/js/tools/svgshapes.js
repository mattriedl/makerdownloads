// Turn an SVG file into flat outlines (polylines and circles) in CSS pixels, for DXF export.
// Handles paths (every command, arcs included), basic shapes, groups, transforms, nested <svg>
// and <use>. Text and embedded pictures can't become cut lines; they're counted so the page can say so.

const PX_PER = { px: 1, pt: 96 / 72, pc: 16, mm: 96 / 25.4, cm: 96 / 2.54, in: 96, em: 16, ex: 8, q: 96 / 101.6 };
const SKIP = new Set(['defs', 'symbol', 'clippath', 'mask', 'pattern', 'marker', 'style', 'script', 'metadata', 'title', 'desc', 'foreignobject', 'lineargradient', 'radialgradient', 'filter']);

/** "10mm" -> px. Percentages use `ref`. Returns null for missing/unknown values. */
export function lengthPx(value, ref = 0) {
    if (value == null || value === '') return null;
    const m = String(value).trim().match(/^([+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?)\s*([a-z%]*)$/i);
    if (!m) return null;
    const n = parseFloat(m[1]);
    const unit = m[2].toLowerCase();
    if (unit === '%') return (n / 100) * ref;
    if (unit === '') return n;
    return unit in PX_PER ? n * PX_PER[unit] : null;
}

// ---- 2D affine matrices [a, b, c, d, e, f] ----
const IDENTITY = [1, 0, 0, 1, 0, 0];
const mul = (m, n) => [
    m[0] * n[0] + m[2] * n[1], m[1] * n[0] + m[3] * n[1],
    m[0] * n[2] + m[2] * n[3], m[1] * n[2] + m[3] * n[3],
    m[0] * n[4] + m[2] * n[5] + m[4], m[1] * n[4] + m[3] * n[5] + m[5],
];
const apply = (m, x, y) => [m[0] * x + m[2] * y + m[4], m[1] * x + m[3] * y + m[5]];
const scaleOf = (m) => Math.sqrt(Math.abs(m[0] * m[3] - m[1] * m[2])) || 1;

export function parseTransform(text) {
    let m = IDENTITY;
    if (!text) return m;
    const re = /(matrix|translate|scale|rotate|skewX|skewY)\s*\(([^)]*)\)/gi;
    let t;
    while ((t = re.exec(text))) {
        const v = (t[2].match(/[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?/gi) || []).map(Number);
        const rad = (deg) => (deg * Math.PI) / 180;
        let n;
        switch (t[1].toLowerCase()) {
            case 'matrix': n = v.length === 6 ? v : IDENTITY; break;
            case 'translate': n = [1, 0, 0, 1, v[0] || 0, v[1] || 0]; break;
            case 'scale': n = [v[0] ?? 1, 0, 0, v[1] ?? v[0] ?? 1, 0, 0]; break;
            case 'rotate': {
                const a = rad(v[0] || 0); const cos = Math.cos(a); const sin = Math.sin(a);
                n = [cos, sin, -sin, cos, 0, 0];
                if (v.length === 3) n = mul(mul([1, 0, 0, 1, v[1], v[2]], n), [1, 0, 0, 1, -v[1], -v[2]]);
                break;
            }
            case 'skewx': n = [1, 0, Math.tan(rad(v[0] || 0)), 1, 0, 0]; break;
            case 'skewy': n = [1, Math.tan(rad(v[0] || 0)), 0, 1, 0, 0]; break;
            default: n = IDENTITY;
        }
        m = mul(m, n);
    }
    return m;
}

/** Map a viewBox onto a viewport (preserveAspectRatio, default xMidYMid meet). */
function viewBoxMatrix(vb, width, height, par = '') {
    if (!vb || !(vb[2] > 0) || !(vb[3] > 0)) return IDENTITY;
    let sx = width / vb[2];
    let sy = height / vb[3];
    const [align = 'xMidYMid', mode = 'meet'] = par.trim().split(/\s+/);
    let tx = -vb[0] * sx; let ty = -vb[1] * sy;
    if (align !== 'none') {
        const s = mode === 'slice' ? Math.max(sx, sy) : Math.min(sx, sy);
        sx = sy = s;
        tx = -vb[0] * s; ty = -vb[1] * s;
        const extraX = width - vb[2] * s; const extraY = height - vb[3] * s;
        if (/xMid/.test(align)) tx += extraX / 2; else if (/xMax/.test(align)) tx += extraX;
        if (/YMid/.test(align)) ty += extraY / 2; else if (/YMax/.test(align)) ty += extraY;
    }
    return [sx, 0, 0, sy, tx, ty];
}

const parseViewBox = (text) => {
    const v = (text || '').trim().split(/[\s,]+/).map(Number);
    return v.length === 4 && v.every(Number.isFinite) ? v : null;
};

// ---- Path data -> subpaths of points ----

/** Split path data into commands with numeric args (arc flags may be written without spaces). */
function tokenizePath(d) {
    const cmds = [];
    const re = /([MmZzLlHhVvCcSsQqTtAa])|([+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?)|([\s,]+)|(.)/g;
    let current = null;
    let t;
    // Arc flags are single digits, so re-scan them character by character.
    let s = d;
    while ((t = re.exec(s))) {
        if (t[1]) { current = { cmd: t[1], args: [] }; cmds.push(current); continue; }
        if (t[2] && current) {
            const isArc = current.cmd === 'A' || current.cmd === 'a';
            const pos = current.args.length % 7;
            if (isArc && (pos === 3 || pos === 4) && /^[01]/.test(t[2]) && t[2].length > 1) {
                // "011.5" as flags+number: take one flag digit and rescan the rest.
                current.args.push(Number(t[2][0]));
                re.lastIndex = t.index + 1;
                continue;
            }
            current.args.push(Number(t[2]));
        }
    }
    return cmds;
}

function flattenCubic(out, p0, p1, p2, p3, tol, depth = 0) {
    // Flat enough when both control points lie close to the chord.
    const dx = p3[0] - p0[0]; const dy = p3[1] - p0[1];
    const d1 = Math.abs((p1[0] - p3[0]) * dy - (p1[1] - p3[1]) * dx);
    const d2 = Math.abs((p2[0] - p3[0]) * dy - (p2[1] - p3[1]) * dx);
    if (depth > 16 || (d1 + d2) * (d1 + d2) <= tol * tol * (dx * dx + dy * dy) * 4) {
        out.push(p3);
        return;
    }
    const m = (a, b) => [(a[0] + b[0]) / 2, (a[1] + b[1]) / 2];
    const p01 = m(p0, p1); const p12 = m(p1, p2); const p23 = m(p2, p3);
    const p012 = m(p01, p12); const p123 = m(p12, p23); const mid = m(p012, p123);
    flattenCubic(out, p0, p01, p012, mid, tol, depth + 1);
    flattenCubic(out, mid, p123, p23, p3, tol, depth + 1);
}

function flattenArc(out, p0, rx, ry, phiDeg, largeArc, sweep, p1, tol) {
    if (p0[0] === p1[0] && p0[1] === p1[1]) return;
    rx = Math.abs(rx); ry = Math.abs(ry);
    if (!rx || !ry) { out.push(p1); return; }
    const phi = (phiDeg * Math.PI) / 180;
    const cos = Math.cos(phi); const sin = Math.sin(phi);
    const dx = (p0[0] - p1[0]) / 2; const dy = (p0[1] - p1[1]) / 2;
    const x1 = cos * dx + sin * dy; const y1 = -sin * dx + cos * dy;
    const lambda = (x1 * x1) / (rx * rx) + (y1 * y1) / (ry * ry);
    if (lambda > 1) { rx *= Math.sqrt(lambda); ry *= Math.sqrt(lambda); }
    const sign = largeArc === sweep ? -1 : 1;
    const num = rx * rx * ry * ry - rx * rx * y1 * y1 - ry * ry * x1 * x1;
    const coef = sign * Math.sqrt(Math.max(0, num / (rx * rx * y1 * y1 + ry * ry * x1 * x1)));
    const cx1 = (coef * rx * y1) / ry; const cy1 = (-coef * ry * x1) / rx;
    const cx = cos * cx1 - sin * cy1 + (p0[0] + p1[0]) / 2;
    const cy = sin * cx1 + cos * cy1 + (p0[1] + p1[1]) / 2;
    const angle = (ux, uy, vx, vy) => {
        const a = Math.atan2(ux * vy - uy * vx, ux * vx + uy * vy);
        return a;
    };
    const t1 = angle(1, 0, (x1 - cx1) / rx, (y1 - cy1) / ry);
    let dt = angle((x1 - cx1) / rx, (y1 - cy1) / ry, (-x1 - cx1) / rx, (-y1 - cy1) / ry);
    if (!sweep && dt > 0) dt -= 2 * Math.PI;
    if (sweep && dt < 0) dt += 2 * Math.PI;
    const r = Math.max(rx, ry);
    const step = tol < r ? 2 * Math.acos(1 - tol / r) : Math.PI / 2;
    const n = Math.max(2, Math.min(720, Math.ceil(Math.abs(dt) / step)));
    for (let i = 1; i <= n; i++) {
        const t = t1 + (dt * i) / n;
        const x = rx * Math.cos(t); const y = ry * Math.sin(t);
        out.push(i === n ? p1 : [cos * x - sin * y + cx, sin * x + cos * y + cy]);
    }
}

/** Path data -> [{ points, closed }] in the path's own coordinates. */
export function pathToPolylines(d, tol = 0.1) {
    const subpaths = [];
    let pts = null;
    let cur = [0, 0]; let start = [0, 0];
    let lastCtrl = null; let lastCmd = '';
    const begin = (p) => { if (pts && pts.length > 1) subpaths.push({ points: pts, closed: false }); pts = [p]; start = p; };
    const lineTo = (p) => { if (!pts) pts = [cur]; pts.push(p); };

    for (const { cmd, args } of tokenizePath(d)) {
        const rel = cmd === cmd.toLowerCase();
        const C = cmd.toUpperCase();
        const abs = (x, y) => (rel ? [cur[0] + x, cur[1] + y] : [x, y]);
        if (C === 'Z') {
            if (pts) {
                if (pts.length > 1) subpaths.push({ points: pts, closed: true });
                pts = null;
            }
            cur = start; lastCtrl = null; lastCmd = 'Z';
            continue;
        }
        const size = { M: 2, L: 2, H: 1, V: 1, C: 6, S: 4, Q: 4, T: 2, A: 7 }[C];
        if (!size) continue;
        for (let i = 0; i + size <= args.length; i += size) {
            const a = args.slice(i, i + size);
            let type = C;
            if (C === 'M' && i > 0) type = 'L'; // extra pairs after M are line-tos
            if (type === 'M') {
                cur = abs(a[0], a[1]); begin(cur); lastCtrl = null;
            } else if (type === 'L') {
                cur = abs(a[0], a[1]); lineTo(cur); lastCtrl = null;
            } else if (type === 'H') {
                cur = [rel ? cur[0] + a[0] : a[0], cur[1]]; lineTo(cur); lastCtrl = null;
            } else if (type === 'V') {
                cur = [cur[0], rel ? cur[1] + a[0] : a[0]]; lineTo(cur); lastCtrl = null;
            } else if (type === 'C' || type === 'S') {
                let c1; let c2; let end;
                if (type === 'C') { c1 = abs(a[0], a[1]); c2 = abs(a[2], a[3]); end = abs(a[4], a[5]); }
                else {
                    c1 = lastCtrl && /[CS]/.test(lastCmd) ? [2 * cur[0] - lastCtrl[0], 2 * cur[1] - lastCtrl[1]] : cur;
                    c2 = abs(a[0], a[1]); end = abs(a[2], a[3]);
                }
                if (!pts) pts = [cur];
                flattenCubic(pts, cur, c1, c2, end, tol);
                lastCtrl = c2; cur = end;
            } else if (type === 'Q' || type === 'T') {
                let q; let end;
                if (type === 'Q') { q = abs(a[0], a[1]); end = abs(a[2], a[3]); }
                else {
                    q = lastCtrl && /[QT]/.test(lastCmd) ? [2 * cur[0] - lastCtrl[0], 2 * cur[1] - lastCtrl[1]] : cur;
                    end = abs(a[0], a[1]);
                }
                if (!pts) pts = [cur];
                const c1 = [cur[0] + (2 / 3) * (q[0] - cur[0]), cur[1] + (2 / 3) * (q[1] - cur[1])];
                const c2 = [end[0] + (2 / 3) * (q[0] - end[0]), end[1] + (2 / 3) * (q[1] - end[1])];
                flattenCubic(pts, cur, c1, c2, end, tol);
                lastCtrl = q; cur = end;
            } else if (type === 'A') {
                const end = abs(a[5], a[6]);
                if (!pts) pts = [cur];
                flattenArc(pts, cur, a[0], a[1], a[2], a[3] ? 1 : 0, a[4] ? 1 : 0, end, tol);
                cur = end; lastCtrl = null;
            }
            lastCmd = type;
        }
    }
    if (pts && pts.length > 1) subpaths.push({ points: pts, closed: false });
    return subpaths;
}

// ---- Basic shapes as path data ----
const num = (el, name, ref = 0) => lengthPx(el.getAttribute(name), ref) ?? 0;

function shapePath(el, vw, vh) {
    switch (el.localName.toLowerCase()) {
        case 'path': return el.getAttribute('d') || '';
        case 'rect': {
            const x = num(el, 'x', vw); const y = num(el, 'y', vh);
            const w = num(el, 'width', vw); const h = num(el, 'height', vh);
            if (w <= 0 || h <= 0) return '';
            let rx = lengthPx(el.getAttribute('rx'), vw); let ry = lengthPx(el.getAttribute('ry'), vh);
            if (rx == null) rx = ry ?? 0; if (ry == null) ry = rx;
            rx = Math.min(Math.abs(rx), w / 2); ry = Math.min(Math.abs(ry), h / 2);
            if (!rx || !ry) return `M${x} ${y}H${x + w}V${y + h}H${x}Z`;
            return `M${x + rx} ${y}H${x + w - rx}A${rx} ${ry} 0 0 1 ${x + w} ${y + ry}V${y + h - ry}A${rx} ${ry} 0 0 1 ${x + w - rx} ${y + h}`
                + `H${x + rx}A${rx} ${ry} 0 0 1 ${x} ${y + h - ry}V${y + ry}A${rx} ${ry} 0 0 1 ${x + rx} ${y}Z`;
        }
        case 'ellipse': case 'circle': {
            const cx = num(el, 'cx', vw); const cy = num(el, 'cy', vh);
            const isCircle = el.localName.toLowerCase() === 'circle';
            const rx = isCircle ? num(el, 'r', Math.hypot(vw, vh) / Math.SQRT2) : num(el, 'rx', vw);
            const ry = isCircle ? rx : num(el, 'ry', vh);
            if (rx <= 0 || ry <= 0) return '';
            return `M${cx - rx} ${cy}A${rx} ${ry} 0 1 0 ${cx + rx} ${cy}A${rx} ${ry} 0 1 0 ${cx - rx} ${cy}Z`;
        }
        case 'line':
            return `M${num(el, 'x1', vw)} ${num(el, 'y1', vh)}L${num(el, 'x2', vw)} ${num(el, 'y2', vh)}`;
        case 'polyline': case 'polygon': {
            const v = (el.getAttribute('points') || '').match(/[+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?/gi) || [];
            if (v.length < 4) return '';
            let d = `M${v[0]} ${v[1]}`;
            for (let i = 2; i + 1 < v.length; i += 2) d += `L${v[i]} ${v[i + 1]}`;
            return el.localName.toLowerCase() === 'polygon' ? `${d}Z` : d;
        }
        default: return '';
    }
}

/** Presentation value from the attribute or the inline style (no stylesheet support). */
function styleValue(el, name) {
    const style = el.getAttribute('style') || '';
    const m = style.match(new RegExp(`(?:^|;)\\s*${name}\\s*:\\s*([^;]+)`, 'i'));
    return (m ? m[1] : el.getAttribute(name))?.trim() ?? null;
}

/**
 * Parse SVG text. Returns { shapes, widthPx, heightPx, skipped: { text, images } }.
 * shapes: [{ points: [[x,y]...], closed, color }] or [{ circle: [cx, cy, r], color }], in CSS px, y down.
 * tolPx: how far a flattened curve may stray from the true curve, in output px.
 */
export function parseSvg(text, { tolPx = 0.1 } = {}) {
    const doc = new DOMParser().parseFromString(text, 'image/svg+xml');
    const root = doc.documentElement;
    if (!root || root.localName.toLowerCase() !== 'svg' || doc.querySelector('parsererror')) {
        throw new Error("That file doesn't look like a valid SVG.");
    }

    const vb = parseViewBox(root.getAttribute('viewBox'));
    let widthPx = lengthPx(root.getAttribute('width'));
    let heightPx = lengthPx(root.getAttribute('height'));
    // A percentage width means "fill the window": fall back to the viewBox size.
    if (/%/.test(root.getAttribute('width') || '')) widthPx = null;
    if (/%/.test(root.getAttribute('height') || '')) heightPx = null;
    if (vb) {
        if (widthPx == null && heightPx == null) { widthPx = vb[2]; heightPx = vb[3]; }
        else if (widthPx == null) widthPx = (heightPx * vb[2]) / vb[3];
        else if (heightPx == null) heightPx = (widthPx * vb[3]) / vb[2];
    }
    const sizeKnown = widthPx != null && heightPx != null;
    const rootMatrix = vb && sizeKnown ? viewBoxMatrix(vb, widthPx, heightPx, root.getAttribute('preserveAspectRatio') || '') : IDENTITY;

    const shapes = [];
    const skipped = { text: 0, images: 0 };
    const byId = (id) => doc.getElementById(id) || doc.querySelector(`[id="${CSS.escape(id)}"]`);

    const walk = (el, matrix, vw, vh, inherited, depth) => {
        if (depth > 40) return;
        const tag = el.localName.toLowerCase();
        if (SKIP.has(tag)) return;
        if (styleValue(el, 'display') === 'none' || styleValue(el, 'visibility') === 'hidden') return;
        const m = mul(matrix, parseTransform(el.getAttribute('transform')));
        const paint = {
            stroke: styleValue(el, 'stroke') ?? inherited.stroke,
            fill: styleValue(el, 'fill') ?? inherited.fill,
        };

        if (tag === 'text' || tag === 'tspan' || tag === 'textpath') { if (tag === 'text') skipped.text++; return; }
        if (tag === 'image') { skipped.images++; return; }

        if (tag === 'use') {
            const href = el.getAttribute('href') || el.getAttributeNS('http://www.w3.org/1999/xlink', 'href') || '';
            const target = href.startsWith('#') ? byId(href.slice(1)) : null;
            if (!target) return;
            const mm = mul(m, [1, 0, 0, 1, num(el, 'x', vw), num(el, 'y', vh)]);
            if (target.localName.toLowerCase() === 'symbol') {
                [...target.children].forEach((child) => walk(child, mm, vw, vh, paint, depth + 1));
            } else {
                walk(target, mm, vw, vh, paint, depth + 1);
            }
            return;
        }

        if (tag === 'svg' && el !== root) {
            const w = lengthPx(el.getAttribute('width'), vw) ?? vw;
            const h = lengthPx(el.getAttribute('height'), vh) ?? vh;
            const inner = mul(mul(m, [1, 0, 0, 1, num(el, 'x', vw), num(el, 'y', vh)]),
                viewBoxMatrix(parseViewBox(el.getAttribute('viewBox')), w, h, el.getAttribute('preserveAspectRatio') || ''));
            [...el.children].forEach((child) => walk(child, inner, w, h, paint, depth + 1));
            return;
        }

        if (['svg', 'g', 'a', 'switch'].includes(tag)) {
            [...el.children].forEach((child) => walk(child, m, vw, vh, paint, depth + 1));
            return;
        }

        const color = paint.stroke && paint.stroke !== 'none' ? paint.stroke : (paint.fill && paint.fill !== 'none' ? paint.fill : 'black');

        // A plain circle stays a true circle when the transform doesn't stretch it.
        const similar = Math.abs(m[0] - m[3]) < 1e-9 && Math.abs(m[1] + m[2]) < 1e-9
            || Math.abs(m[0] + m[3]) < 1e-9 && Math.abs(m[1] - m[2]) < 1e-9;
        if (tag === 'circle' && similar) {
            const r = num(el, 'r', Math.hypot(vw, vh) / Math.SQRT2);
            if (r > 0) {
                const [cx, cy] = apply(m, num(el, 'cx', vw), num(el, 'cy', vh));
                shapes.push({ circle: [cx, cy, r * scaleOf(m)], color });
            }
            return;
        }

        const d = shapePath(el, vw, vh);
        if (!d) return;
        const localTol = tolPx / scaleOf(m);
        for (const sub of pathToPolylines(d, localTol)) {
            shapes.push({ points: sub.points.map(([x, y]) => apply(m, x, y)), closed: sub.closed, color });
        }
    };

    const vw = vb ? vb[2] : (widthPx ?? 300);
    const vh = vb ? vb[3] : (heightPx ?? 150);
    walk(root, rootMatrix, vw, vh, { stroke: null, fill: null }, 0);

    return { shapes, widthPx, heightPx, sizeKnown, skipped };
}

/** Bounding box of parsed shapes. */
export function bounds(shapes) {
    let minX = Infinity; let minY = Infinity; let maxX = -Infinity; let maxY = -Infinity;
    for (const s of shapes) {
        if (s.circle) {
            const [cx, cy, r] = s.circle;
            minX = Math.min(minX, cx - r); maxX = Math.max(maxX, cx + r);
            minY = Math.min(minY, cy - r); maxY = Math.max(maxY, cy + r);
        } else {
            for (const [x, y] of s.points) {
                if (x < minX) minX = x; if (x > maxX) maxX = x;
                if (y < minY) minY = y; if (y > maxY) maxY = y;
            }
        }
    }
    return Number.isFinite(minX) ? { minX, minY, maxX, maxY, width: maxX - minX, height: maxY - minY } : null;
}
