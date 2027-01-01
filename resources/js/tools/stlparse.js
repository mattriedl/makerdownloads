// STL reading (binary and ASCII) plus size, volume and triangle count.

/** Returns { positions: Float32Array (9 per triangle), count }. */
export function parseStl(buffer) {
    const bytes = new Uint8Array(buffer);
    const view = new DataView(buffer);
    // Binary STL: 80-byte header, triangle count, then 50 bytes per triangle.
    if (bytes.length >= 84) {
        const count = view.getUint32(80, true);
        if (84 + count * 50 === bytes.length) {
            const positions = new Float32Array(count * 9);
            for (let i = 0; i < count; i++) {
                const o = 84 + i * 50 + 12; // skip the stored normal
                for (let k = 0; k < 9; k++) positions[i * 9 + k] = view.getFloat32(o + k * 4, true);
            }
            return { positions, count };
        }
    }
    const text = new TextDecoder().decode(bytes);
    if (!/^\s*solid/i.test(text) || !/vertex/i.test(text)) throw new Error("That file doesn't look like an STL model.");
    const nums = [];
    const re = /vertex\s+([-+\d.eE]+)\s+([-+\d.eE]+)\s+([-+\d.eE]+)/g;
    let m;
    while ((m = re.exec(text))) nums.push(Number(m[1]), Number(m[2]), Number(m[3]));
    const count = Math.floor(nums.length / 9);
    return { positions: new Float32Array(nums.slice(0, count * 9)), count };
}

export function stlStats({ positions, count }) {
    let minX = Infinity; let minY = Infinity; let minZ = Infinity; let maxX = -Infinity; let maxY = -Infinity; let maxZ = -Infinity;
    let volume = 0; let area = 0;
    for (let i = 0; i < count; i++) {
        const o = i * 9;
        const ax = positions[o]; const ay = positions[o + 1]; const az = positions[o + 2];
        const bx = positions[o + 3]; const by = positions[o + 4]; const bz = positions[o + 5];
        const cx = positions[o + 6]; const cy = positions[o + 7]; const cz = positions[o + 8];
        for (const [x, y, z] of [[ax, ay, az], [bx, by, bz], [cx, cy, cz]]) {
            if (x < minX) minX = x; if (x > maxX) maxX = x;
            if (y < minY) minY = y; if (y > maxY) maxY = y;
            if (z < minZ) minZ = z; if (z > maxZ) maxZ = z;
        }
        // Signed volume of the tetrahedron from the origin; sums to the solid's volume for a closed mesh.
        volume += (ax * (by * cz - bz * cy) - ay * (bx * cz - bz * cx) + az * (bx * cy - by * cx)) / 6;
        const ux = bx - ax; const uy = by - ay; const uz = bz - az; const vx = cx - ax; const vy = cy - ay; const vz = cz - az;
        area += Math.hypot(uy * vz - uz * vy, uz * vx - ux * vz, ux * vy - uy * vx) / 2;
    }
    return { min: [minX, minY, minZ], max: [maxX, maxY, maxZ], size: [maxX - minX, maxY - minY, maxZ - minZ], volume: Math.abs(volume), area, count };
}
