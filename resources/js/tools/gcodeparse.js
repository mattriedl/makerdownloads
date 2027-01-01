// G-code reading for the viewer: moves as segments, grouped by layer (Z), for 3D printers and CNC.

/**
 * Returns { segments: Float32Array [x1,y1,z1,x2,y2,z2,kind]..., layers: [z...], stats }.
 * kind: 0 travel/rapid, 1 extrude or cut.
 */
export function parseGcode(text) {
    let x = 0; let y = 0; let z = 0; let e = 0;
    let absolute = true; let absE = true; let inch = false;
    const out = [];
    let filament = 0; let hasE = false; let moves = 0;
    let minX = Infinity; let minY = Infinity; let minZ = Infinity; let maxX = -Infinity; let maxY = -Infinity; let maxZ = -Infinity;
    const zs = new Set();
    let lastMotion = 0;
    // A file with extrusion (E) anywhere is a 3D print: moves without E are then travel moves.
    hasE = /^[ \t]*G0?[123](?![0-9])[^;\n]*E[-+]?\d/im.test(text);
    const lines = text.split(/\r?\n/);
    for (let raw of lines) {
        const semi = raw.indexOf(';');
        if (semi >= 0) raw = raw.slice(0, semi);
        raw = raw.replace(/\([^)]*\)/g, '').trim().toUpperCase();
        if (!raw) continue;
        const words = {};
        const codes = [];
        const re = /([A-Z])\s*([-+]?\d*\.?\d+)/g;
        let m;
        while ((m = re.exec(raw))) {
            if (m[1] === 'G') codes.push(Number(m[2]));
            else if (m[1] === 'M') codes.push(1000 + Number(m[2]));
            else if (!(m[1] in words)) words[m[1]] = Number(m[2]);
        }
        // Several codes can share a line ("G20 G90 G0 X1"): settings first, then the move.
        for (const c of codes) {
            if (c === 20) inch = true;
            else if (c === 21) inch = false;
            else if (c === 90) { absolute = true; absE = true; }
            else if (c === 91) { absolute = false; absE = false; }
            else if (c === 1082) absE = true;
            else if (c === 1083) absE = false;
        }
        let g = codes.find((c) => c === 0 || c === 1 || c === 2 || c === 3 || c === 92);
        if (g === undefined && ('X' in words || 'Y' in words || 'Z' in words) && !codes.length) g = lastMotion; // modal move
        const u = inch ? 25.4 : 1;
        switch (g) {
            case 92: if ('E' in words) e = words.E; if ('X' in words) x = words.X * u; if ('Y' in words) y = words.Y * u; if ('Z' in words) z = words.Z * u; break;
            case 0: case 1: case 2: case 3: {
                lastMotion = g;
                const nx = 'X' in words ? (absolute ? words.X * u : x + words.X * u) : x;
                const ny = 'Y' in words ? (absolute ? words.Y * u : y + words.Y * u) : y;
                const nz = 'Z' in words ? (absolute ? words.Z * u : z + words.Z * u) : z;
                let extrude = false;
                if ('E' in words) {
                    const de = absE ? words.E - e : words.E;
                    e = absE ? words.E : e + words.E;
                    if (de > 0) { extrude = true; filament += de; }
                }
                const kind = g === 0 ? 0 : (extrude || !hasE ? 1 : 0);
                const pts = [];
                if ((g === 2 || g === 3) && ('I' in words || 'J' in words)) {
                    // Arc around the centre given by I/J (offsets from the start), drawn as short lines.
                    const cx = x + (words.I || 0) * u; const cy = y + (words.J || 0) * u;
                    let a0 = Math.atan2(y - cy, x - cx); let a1 = Math.atan2(ny - cy, nx - cx);
                    const r = Math.hypot(x - cx, y - cy);
                    if (g === 2) { if (a1 >= a0) a1 -= 2 * Math.PI; } else if (a1 <= a0) a1 += 2 * Math.PI;
                    const steps = Math.max(4, Math.min(180, Math.ceil(Math.abs(a1 - a0) * r / 1)));
                    for (let i = 1; i <= steps; i++) { const t = i / steps; pts.push([cx + r * Math.cos(a0 + (a1 - a0) * t), cy + r * Math.sin(a0 + (a1 - a0) * t), z + (nz - z) * t]); }
                } else {
                    pts.push([nx, ny, nz]);
                }
                let px = x; let py = y; let pz = z;
                for (const [qx, qy, qz] of pts) {
                    out.push(px, py, pz, qx, qy, qz, kind);
                    if (kind === 1) {
                        for (const [vx, vy, vz] of [[px, py, pz], [qx, qy, qz]]) {
                            if (vx < minX) minX = vx; if (vx > maxX) maxX = vx;
                            if (vy < minY) minY = vy; if (vy > maxY) maxY = vy;
                            if (vz < minZ) minZ = vz; if (vz > maxZ) maxZ = vz;
                        }
                        zs.add(Math.round(qz * 1000) / 1000);
                    }
                    px = qx; py = qy; pz = qz;
                }
                x = nx; y = ny; z = nz; moves++;
                break;
            }
            default: break;
        }
    }
    return {
        segments: Float32Array.from(out),
        layers: [...zs].sort((a, b) => a - b),
        stats: { moves, filament, hasE, bounds: Number.isFinite(minX) ? { minX, minY, minZ, maxX, maxY, maxZ } : null },
    };
}
