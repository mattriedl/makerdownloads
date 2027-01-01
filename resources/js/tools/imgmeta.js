// Read and write the DPI (print resolution) stored in PNG and JPEG files, without re-encoding.
// PNG keeps it in a pHYs chunk (pixels per metre); JPEG in the JFIF header and often in EXIF too.

import { crc32 } from './common.js';

const INCH = 0.0254;

export function isPng(b) {
    return b.length > 8 && b[0] === 0x89 && b[1] === 0x50 && b[2] === 0x4e && b[3] === 0x47;
}

export function isJpeg(b) {
    return b.length > 3 && b[0] === 0xff && b[1] === 0xd8;
}

const u32 = (b, i) => ((b[i] << 24) | (b[i + 1] << 16) | (b[i + 2] << 8) | b[i + 3]) >>> 0;
const u16 = (b, i) => (b[i] << 8) | b[i + 1];

/** { x, y } in dots per inch, or null when the file doesn't say. */
export function readDpi(bytes) {
    if (isPng(bytes)) return readPngDpi(bytes);
    if (isJpeg(bytes)) return readJpegDpi(bytes);
    return null;
}

function readPngDpi(b) {
    let i = 8;
    while (i + 8 <= b.length) {
        const len = u32(b, i);
        const type = String.fromCharCode(b[i + 4], b[i + 5], b[i + 6], b[i + 7]);
        if (type === 'pHYs' && len === 9) {
            if (b[i + 16] !== 1) return null; // unit 0 = aspect ratio only, no real size
            return { x: Math.round(u32(b, i + 8) * INCH), y: Math.round(u32(b, i + 12) * INCH) };
        }
        if (type === 'IDAT' || type === 'IEND') return null;
        i += 12 + len;
    }
    return null;
}

function* jpegSegments(b) {
    let i = 2;
    while (i + 4 <= b.length && b[i] === 0xff) {
        const marker = b[i + 1];
        if (marker === 0xd9 || marker === 0xda) return; // end of image / start of scan
        const len = u16(b, i + 2);
        yield { marker, start: i, data: i + 4, len };
        i += 2 + len;
    }
}

function readJpegDpi(b) {
    let exif = null;
    for (const seg of jpegSegments(b)) {
        if (seg.marker === 0xe0 && String.fromCharCode(...b.subarray(seg.data, seg.data + 4)) === 'JFIF') {
            const unit = b[seg.data + 7];
            const x = u16(b, seg.data + 8);
            const y = u16(b, seg.data + 10);
            if (unit === 1 && x > 1) return { x, y };
            if (unit === 2 && x > 1) return { x: Math.round(x * 2.54), y: Math.round(y * 2.54) };
        }
        if (seg.marker === 0xe1 && !exif) exif = readExifDpi(b, seg);
    }
    return exif;
}

/** Locate IFD0's resolution tags inside an APP1 Exif segment. */
function exifResolution(b, seg) {
    const s = seg.data;
    if (String.fromCharCode(...b.subarray(s, s + 4)) !== 'Exif') return null;
    const t = s + 6; // start of the TIFF header
    const le = b[t] === 0x49;
    const r16 = (i) => (le ? b[i] | (b[i + 1] << 8) : u16(b, i));
    const r32 = (i) => (le ? (b[i] | (b[i + 1] << 8) | (b[i + 2] << 16) | (b[i + 3] << 24)) >>> 0 : u32(b, i));
    const ifd = t + r32(t + 4);
    if (ifd + 2 > b.length) return null;
    const out = { le, tags: {} };
    const count = r16(ifd);
    for (let n = 0; n < count; n++) {
        const e = ifd + 2 + n * 12;
        const tag = r16(e);
        if (tag === 0x011a || tag === 0x011b) out.tags[tag] = t + r32(e + 8); // RATIONAL: offset to 2 longs
        if (tag === 0x0128) out.tags[tag] = e + 8; // SHORT stored in the entry itself
    }
    out.r32 = r32;
    out.r16 = r16;
    return out;
}

function readExifDpi(b, seg) {
    const res = exifResolution(b, seg);
    if (!res || !res.tags[0x011a]) return null;
    const rational = (i) => res.r32(i) / (res.r32(i + 4) || 1);
    const unit = res.tags[0x0128] ? res.r16(res.tags[0x0128]) : 2;
    let x = rational(res.tags[0x011a]);
    let y = res.tags[0x011b] ? rational(res.tags[0x011b]) : x;
    if (unit === 3) { x *= 2.54; y *= 2.54; }
    if (unit === 1 || !(x > 1)) return null;
    return { x: Math.round(x), y: Math.round(y) };
}

/** Return a copy of the file with its DPI set to `dpi`. Pixels are untouched. */
export function writeDpi(bytes, dpi) {
    dpi = Math.max(1, Math.min(65535, Math.round(dpi)));
    if (isPng(bytes)) return writePngDpi(bytes, dpi);
    if (isJpeg(bytes)) return writeJpegDpi(bytes, dpi);
    return bytes;
}

function writePngDpi(b, dpi) {
    const ppm = Math.round(dpi / INCH);
    const chunk = new Uint8Array(21);
    const view = new DataView(chunk.buffer);
    view.setUint32(0, 9);
    chunk.set([0x70, 0x48, 0x59, 0x73], 4); // "pHYs"
    view.setUint32(8, ppm);
    view.setUint32(12, ppm);
    chunk[16] = 1;
    view.setUint32(17, crc32(chunk.subarray(4, 17)));

    // Keep every chunk except an old pHYs; put the new one straight after IHDR.
    const parts = [b.subarray(0, 8)];
    let i = 8;
    while (i + 8 <= b.length) {
        const len = u32(b, i);
        const type = String.fromCharCode(b[i + 4], b[i + 5], b[i + 6], b[i + 7]);
        const end = i + 12 + len;
        if (type !== 'pHYs') parts.push(b.subarray(i, end));
        if (type === 'IHDR') parts.push(chunk);
        i = end;
    }
    return concat(parts);
}

function writeJpegDpi(src, dpi) {
    const b = src.slice(); // EXIF values are patched in place
    let jfif = null;
    for (const seg of jpegSegments(b)) {
        if (seg.marker === 0xe0 && !jfif && String.fromCharCode(...b.subarray(seg.data, seg.data + 4)) === 'JFIF') jfif = seg;
        if (seg.marker === 0xe1) {
            const res = exifResolution(b, seg);
            if (res) {
                const w32 = (i, v) => {
                    const bytes = res.le ? [v & 255, (v >> 8) & 255, (v >> 16) & 255, (v >>> 24) & 255] : [(v >>> 24) & 255, (v >> 16) & 255, (v >> 8) & 255, v & 255];
                    b.set(bytes, i);
                };
                for (const tag of [0x011a, 0x011b]) {
                    if (res.tags[tag] && res.tags[tag] + 8 <= b.length) { w32(res.tags[tag], dpi); w32(res.tags[tag] + 4, 1); }
                }
                if (res.tags[0x0128]) b.set(res.le ? [2, 0] : [0, 2], res.tags[0x0128]);
            }
        }
    }
    if (jfif) {
        b[jfif.data + 7] = 1;
        b.set([dpi >> 8, dpi & 255, dpi >> 8, dpi & 255], jfif.data + 8);
        return b;
    }
    // No JFIF header: add one right after the start-of-image marker.
    const app0 = new Uint8Array([0xff, 0xe0, 0, 16, 0x4a, 0x46, 0x49, 0x46, 0, 1, 1, 1, dpi >> 8, dpi & 255, dpi >> 8, dpi & 255, 0, 0]);
    return concat([b.subarray(0, 2), app0, b.subarray(2)]);
}

function concat(parts) {
    const out = new Uint8Array(parts.reduce((n, p) => n + p.length, 0));
    let o = 0;
    for (const p of parts) { out.set(p, o); o += p.length; }
    return out;
}
