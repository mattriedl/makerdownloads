// Shared helpers for the browser-based maker tools (/tools). Nothing here uploads anything:
// files are read, converted and saved on the visitor's own device.

export const $ = (selector, root = document) => root.querySelector(selector);
export const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

/** "photo.final.png" -> "photo.final" */
export function baseName(name) {
    const i = name.lastIndexOf('.');
    return i > 0 ? name.slice(0, i) : name;
}

export function formatBytes(bytes) {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / 1024 / 1024).toFixed(2)} MB`;
}

/** Save a Blob as a file. The object URL is released once the browser has started the download. */
export function download(blob, filename) {
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    a.rel = 'noopener';
    document.body.append(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 60_000);
}

export function isSvgFile(file) {
    return file.type === 'image/svg+xml' || /\.svgz?$/i.test(file.name);
}

/**
 * Decode an image file into something drawImage() accepts, plus its pixel size.
 * SVG goes through <img> (createImageBitmap does not take SVG blobs in every browser).
 */
export async function loadImage(file) {
    if (!isSvgFile(file) && 'createImageBitmap' in window) {
        try {
            const bitmap = await createImageBitmap(file);
            return { source: bitmap, width: bitmap.width, height: bitmap.height };
        } catch {
            // Fall through to <img>, which some browsers decode more formats with.
        }
    }
    const url = URL.createObjectURL(file);
    try {
        const img = new Image();
        img.decoding = 'async';
        img.src = url;
        await img.decode();
        if (!img.naturalWidth) throw new Error('empty');
        return { source: img, width: img.naturalWidth, height: img.naturalHeight, url };
    } catch {
        URL.revokeObjectURL(url);
        throw new Error(`Your browser can't open “${file.name}”. Try saving it as PNG or JPG first.`);
    }
}

/** Draw an image onto a new canvas of the given size (defaults to its own size). */
export function toCanvas(image, width = image.width, height = image.height, background = null) {
    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(width));
    canvas.height = Math.max(1, Math.round(height));
    const ctx = canvas.getContext('2d');
    if (background) {
        ctx.fillStyle = background;
        ctx.fillRect(0, 0, canvas.width, canvas.height);
    }
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = 'high';
    drawScaled(ctx, image.source ?? image, image.width, image.height, canvas.width, canvas.height);
    return canvas;
}

/**
 * Big reductions in one drawImage step look grainy, so shrink by halves first, then finish.
 */
function drawScaled(ctx, source, sw, sh, dw, dh) {
    let src = source;
    let w = sw;
    let h = sh;
    while (w / 2 >= dw && h / 2 >= dh) {
        const step = document.createElement('canvas');
        step.width = Math.round(w / 2);
        step.height = Math.round(h / 2);
        const sctx = step.getContext('2d');
        sctx.imageSmoothingQuality = 'high';
        sctx.drawImage(src, 0, 0, step.width, step.height);
        src = step;
        w = step.width;
        h = step.height;
    }
    ctx.drawImage(src, 0, 0, dw, dh);
}

export function canvasToBlob(canvas, type, quality) {
    return new Promise((resolve, reject) => {
        canvas.toBlob((blob) => (blob ? resolve(blob) : reject(new Error('The browser could not create the file.'))), type, quality);
    });
}

/** Does this browser encode the given type from a canvas? (Older Safari returns PNG for WEBP.) */
export async function canEncode(type) {
    const c = document.createElement('canvas');
    c.width = c.height = 2;
    try {
        const blob = await canvasToBlob(c, type, 0.9);
        return blob.type === type;
    } catch {
        return false;
    }
}

/** Wire a drop zone (a <label> wrapping a file <input>) so files can be dropped or picked. */
export function setupDropzone(zone, onFiles) {
    const input = zone.querySelector('input[type=file]');
    input.addEventListener('change', () => {
        if (input.files.length) onFiles([...input.files]);
        input.value = '';
    });
    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (event) => {
        event.preventDefault();
        zone.classList.add('is-dragging');
    }));
    ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, (event) => {
        event.preventDefault();
        zone.classList.remove('is-dragging');
    }));
    zone.addEventListener('drop', (event) => {
        const files = [...(event.dataTransfer?.files ?? [])];
        if (files.length) onFiles(input.multiple ? files : files.slice(0, 1));
    });
}

export function showError(root, message) {
    const box = root.querySelector('[data-error]');
    if (!box) return;
    box.textContent = message || '';
    box.hidden = !message;
}

export function debounce(fn, wait = 250) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
}

// ---- ZIP (stored, no compression: PNG/JPG/WEBP are compressed already) ----

const CRC_TABLE = (() => {
    const table = new Uint32Array(256);
    for (let n = 0; n < 256; n++) {
        let c = n;
        for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        table[n] = c >>> 0;
    }
    return table;
})();

export function crc32(bytes, crc = 0xffffffff) {
    for (let i = 0; i < bytes.length; i++) crc = CRC_TABLE[(crc ^ bytes[i]) & 0xff] ^ (crc >>> 8);
    return (crc ^ 0xffffffff) >>> 0;
}

/** files: [{ name, data: Uint8Array }] -> Blob (application/zip) */
export function makeZip(files) {
    const encoder = new TextEncoder();
    const parts = [];
    const central = [];
    let offset = 0;
    const used = new Set();
    const now = new Date();
    const dosTime = (now.getHours() << 11) | (now.getMinutes() << 5) | (now.getSeconds() >> 1);
    const dosDate = ((now.getFullYear() - 1980) << 9) | ((now.getMonth() + 1) << 5) | now.getDate();

    for (const file of files) {
        // Two inputs can share a name ("logo.png" from two folders): number the repeats.
        let name = file.name;
        for (let n = 2; used.has(name.toLowerCase()); n++) name = `${baseName(file.name)} (${n})${file.name.slice(baseName(file.name).length)}`;
        used.add(name.toLowerCase());

        const nameBytes = encoder.encode(name);
        const crc = crc32(file.data);
        const size = file.data.length;

        const local = new DataView(new ArrayBuffer(30));
        local.setUint32(0, 0x04034b50, true);
        local.setUint16(4, 20, true);
        local.setUint16(6, 0x0800, true); // UTF-8 names
        local.setUint16(8, 0, true); // stored
        local.setUint16(10, dosTime, true);
        local.setUint16(12, dosDate, true);
        local.setUint32(14, crc, true);
        local.setUint32(18, size, true);
        local.setUint32(22, size, true);
        local.setUint16(26, nameBytes.length, true);
        local.setUint16(28, 0, true);
        parts.push(local, nameBytes, file.data);

        const entry = new DataView(new ArrayBuffer(46));
        entry.setUint32(0, 0x02014b50, true);
        entry.setUint16(4, 20, true);
        entry.setUint16(6, 20, true);
        entry.setUint16(8, 0x0800, true);
        entry.setUint16(10, 0, true);
        entry.setUint16(12, dosTime, true);
        entry.setUint16(14, dosDate, true);
        entry.setUint32(16, crc, true);
        entry.setUint32(20, size, true);
        entry.setUint32(24, size, true);
        entry.setUint16(28, nameBytes.length, true);
        entry.setUint32(42, offset, true);
        central.push(entry, nameBytes);

        offset += 30 + nameBytes.length + size;
    }

    const centralSize = central.reduce((sum, part) => sum + part.byteLength, 0);
    const end = new DataView(new ArrayBuffer(22));
    end.setUint32(0, 0x06054b50, true);
    end.setUint16(8, files.length, true);
    end.setUint16(10, files.length, true);
    end.setUint32(12, centralSize, true);
    end.setUint32(16, offset, true);

    return new Blob([...parts, ...central, end], { type: 'application/zip' });
}
