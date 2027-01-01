// Layered stencil maker (UI). The work happens in stencil-worker.js.
import { $, baseName, canvasToBlob, debounce, download, loadImage, makeZip, setupDropzone, showError, toCanvas } from './common.js';
import { gate } from './gate.js';
import { writeDpi } from './imgmeta.js';
import { hex, layersToDxf, round } from './vector.js';

const MM_PER = { mm: 1, in: 25.4 };

export default function init(root) {
    const form = $('[data-options]', root);
    const busy = $('[data-busy]', root);
    const composite = $('[data-composite]', root);
    const list = $('[data-layer-list]', root);
    const summary = $('[data-summary]', root);
    const worker = new Worker(new URL('./stencil-worker.js', import.meta.url), { type: 'module' });

    let source = null;
    let result = null;
    let job = 0;

    const opt = (n) => form.elements[n];
    const style = () => form.elements.style.value;
    const widthMm = () => (Number(opt('outWidth').value) || 0) * MM_PER[opt('outUnit').value];
    const pxPerMm = () => (source && widthMm() > 0 ? source.width / widthMm() : 4);

    const sync = () => {
        root.querySelectorAll('[data-value-of]').forEach((el) => { el.textContent = opt(el.dataset.valueOf).value; });
        root.querySelectorAll('[data-show-for]').forEach((el) => { el.hidden = el.dataset.showFor !== style(); });
        opt('bridgeMm').disabled = !opt('bridges').checked;
        const t = Number(opt('tones').value);
        $('[data-tones-note]', root).textContent = `${t} tones: a base coat plus ${t - 1} stencil${t - 1 === 1 ? '' : 's'}.`;
    };

    worker.onmessage = (event) => {
        const data = event.data;
        if (data.id !== job) return;
        busy.hidden = true;
        if (data.error) { showError(root, `The stencil couldn't be made: ${data.error}`); return; }
        result = data;
        render();
    };

    const run = () => {
        if (!source) return;
        showError(root, '');
        busy.hidden = false;
        job += 1;
        const pixels = source.pixels.slice();
        worker.postMessage({
            id: job, width: source.width, height: source.height, pixels: pixels.buffer,
            settings: {
                tones: Number(opt('tones').value),
                balance: opt('balance').value,
                detail: 6 - Number(opt('detail').value),
                style: style(),
                bridges: opt('bridges').checked,
                bridgePx: Number(opt('bridgeMm').value) * pxPerMm(),
                speckle: Math.round((Number(opt('speckle').value) * pxPerMm()) ** 2),
                smoothing: 1,
                invert: opt('invert').checked,
            },
        }, [pixels.buffer]);
    };
    const runSoon = debounce(run, 350);

    // ---- Output files ----
    const frame = () => {
        // Sheet border and registration holes sit in a margin around the artwork.
        if (!opt('border').checked) return null;
        const m = 12 * pxPerMm();
        const r = 1.5 * pxPerMm();
        const { width: W, height: H } = result;
        return {
            m, r,
            rect: [[-m, -m], [W + m, -m], [W + m, H + m], [-m, H + m]],
            holes: [[-m / 2, -m / 2], [W + m / 2, -m / 2], [W + m / 2, H + m / 2], [-m / 2, H + m / 2]],
        };
    };

    const layerSvg = (layer, index) => {
        const f = frame();
        const { width: W, height: H } = result;
        const vb = f ? [-f.m, -f.m, W + 2 * f.m, H + 2 * f.m] : [0, 0, W, H];
        const mmW = (vb[2] / pxPerMm()).toFixed(2); const mmH = (vb[3] / pxPerMm()).toFixed(2);
        const fill = style() === 'stencil' ? '#000000' : hex(layer.color);
        const paths = layer.shapes.map((s) => `<path d="${s.d}"/>`).join('');
        let extra = '';
        if (f) {
            extra += `<polygon points="${f.rect.map((p) => p.map((v) => round(v)).join(',')).join(' ')}" fill="none" stroke="#000000" stroke-width="${round(0.25 * pxPerMm())}"/>`;
            extra += f.holes.map(([x, y]) => `<circle cx="${round(x)}" cy="${round(y)}" r="${round(f.r)}" fill="#000000"/>`).join('');
        }
        const title = style() === 'stencil' ? `Stencil ${index + 1}: cut out the black areas` : `Layer ${index + 1}`;
        return `<?xml version="1.0" encoding="UTF-8"?>\n<svg xmlns="http://www.w3.org/2000/svg" width="${mmW}mm" height="${mmH}mm" viewBox="${vb.map((v) => round(v)).join(' ')}">\n<title>${title}</title>\n<g fill="${fill}" fill-rule="evenodd">${paths}</g>\n${extra}\n</svg>\n`;
    };

    const layerDxf = (layer, index) => {
        const f = frame();
        const extraShapes = f ? [{ layer: 'BORDER', points: f.rect, closed: true }, ...f.holes.map(([x, y]) => ({ layer: 'REGISTRATION', circle: [x, y, f.r] }))] : [];
        const unit = opt('outUnit').value;
        return layersToDxf([layer], result, { width: Number(opt('outWidth').value), unit, extraShapes, names: [`LAYER_${index + 1}`] });
    };

    const compositeSvg = (withIslands = true) => {
        const { width: W, height: H } = result;
        const layers = result.layers.map((l) => `<g fill="${hex(l.color)}" fill-rule="evenodd">${l.shapes.map((s) => `<path d="${s.d}"/>`).join('')}</g>`).join('');
        const islands = withIslands ? result.layers.map((l) => l.islands.map((s) => `<path d="${s.d}"/>`).join('')).join('') : '';
        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}"><rect width="${W}" height="${H}" fill="${hex(result.base)}"/>${layers}`
            + (islands ? `<g fill="none" stroke="#e11d48" stroke-width="${round(Math.max(2, W / 300))}" fill-rule="evenodd">${islands}</g>` : '') + '</svg>';
    };

    const pngOf = async (svgText) => {
        // Printable copy at 150 DPI, for cutting by hand.
        const dpi = 150;
        const doc = new DOMParser().parseFromString(svgText, 'image/svg+xml').documentElement;
        const wIn = parseFloat(doc.getAttribute('width')) / 25.4; const hIn = parseFloat(doc.getAttribute('height')) / 25.4;
        const w = Math.min(10000, Math.round(wIn * dpi)); const h = Math.min(10000, Math.round(hIn * dpi));
        doc.setAttribute('width', w); doc.setAttribute('height', h);
        const url = URL.createObjectURL(new Blob([new XMLSerializer().serializeToString(doc)], { type: 'image/svg+xml' }));
        try {
            const img = new Image(); img.src = url; await img.decode();
            const canvas = toCanvas({ source: img, width: w, height: h }, w, h, '#ffffff');
            const blob = await canvasToBlob(canvas, 'image/png');
            return writeDpi(new Uint8Array(await blob.arrayBuffer()), dpi);
        } finally { URL.revokeObjectURL(url); }
    };

    const render = () => {
        if (!result) return;
        composite.innerHTML = compositeSvg();
        list.innerHTML = '';
        const stencil = style() === 'stencil';
        let islandsLeft = 0; let bridges = 0;
        result.layers.forEach((layer, i) => {
            islandsLeft += layer.islands.length; bridges += layer.bridges;
            const li = document.createElement('li');
            li.className = 'stencil-layer panel';
            const svg = layerSvg(layer, i).replace(/^<\?xml[^>]*>\s*/, '');
            const islandNote = stencil && layer.islands.length ? `<p class="stencil-warn">${layer.islands.length} loose piece${layer.islands.length === 1 ? '' : 's'} would fall out (outlined in red on the preview). Turn on bridges, or raise "Ignore specks".</p>` : '';
            li.innerHTML = `<div class="stencil-thumb">${svg}</div>
                <div class="stencil-info">
                    <p class="font-semibold">${stencil ? `Stencil ${i + 1}` : `Layer ${i + 1}`} <span class="stencil-swatch" style="background:${hex(layer.color)}"></span> <span class="text-muted text-sm">${hex(layer.color)}</span></p>
                    <p class="text-sm text-muted">${Math.round(layer.coverage * 100)}% of the area${stencil && layer.bridges ? `, ${layer.bridges} bridge${layer.bridges === 1 ? '' : 's'} added` : ''}.</p>
                    ${islandNote}
                    <p class="mt-2 flex flex-wrap gap-2">
                        <button type="button" class="btn-quiet" data-get="svg">SVG</button>
                        <button type="button" class="btn-quiet" data-get="dxf">DXF</button>
                        <button type="button" class="btn-quiet" data-get="png">PNG to print</button>
                    </p>
                </div>`;
            const name = `${baseName(source.name)}-${stencil ? 'stencil' : 'layer'}-${i + 1}`;
            li.querySelector('[data-get=svg]').addEventListener('click', async () => (await gate(root)) && download(new Blob([layerSvg(layer, i)], { type: 'image/svg+xml' }), `${name}.svg`));
            li.querySelector('[data-get=dxf]').addEventListener('click', async () => (await gate(root)) && download(new Blob([layerDxf(layer, i)], { type: 'application/dxf' }), `${name}.dxf`));
            li.querySelector('[data-get=png]').addEventListener('click', async () => (await gate(root)) && download(new Blob([await pngOf(layerSvg(layer, i))], { type: 'image/png' }), `${name}.png`));
            list.append(li);
        });
        const sheet = opt('outWidth').value + ' ' + opt('outUnit').value;
        summary.textContent = (stencil
            ? [
                `Paint the base coat (${hex(result.base)}) over the whole area first, then spray through stencil 1 to ${result.layers.length}, lightest to darkest.`,
                bridges ? `${bridges} bridge${bridges === 1 ? ' holds' : 's hold'} loose pieces in place.` : '',
                islandsLeft ? `${islandsLeft} loose piece${islandsLeft === 1 ? '' : 's'} still need fixing.` : '',
            ]
            : [`Cut the base piece (${hex(result.base)}) as a full rectangle, then stack layers 1 to ${result.layers.length} on top, lightest to darkest.`])
            .concat(`Artwork width: ${sheet}.`).filter(Boolean).join(' ');
        root.querySelector('[data-results]').hidden = false;
    };

    setupDropzone($('[data-drop]', root), async ([file]) => {
        showError(root, '');
        try {
            const image = await loadImage(file);
            const long = Math.max(image.width, image.height);
            const scale = long > 1000 ? 1000 / long : (long < 500 ? 500 / long : 1);
            const canvas = toCanvas(image, image.width * scale, image.height * scale);
            source = { name: file.name, width: canvas.width, height: canvas.height, pixels: canvas.getContext('2d').getImageData(0, 0, canvas.width, canvas.height).data };
            image.source.close?.();
            if (image.url) URL.revokeObjectURL(image.url);
            $('[data-original]', root).src = canvas.toDataURL('image/jpeg', 0.85);
            root.querySelector('[data-workspace]').hidden = false;
            sync();
            run();
        } catch (error) {
            showError(root, error.message);
        }
    });

    form.addEventListener('input', (event) => {
        sync();
        if (['outUnit'].includes(event.target.name)) return;
        if (event.target.name === 'border') { render(); return; }
        runSoon();
    });
    opt('outUnit').addEventListener('change', () => {
        const w = Number(opt('outWidth').value) || 0;
        opt('outWidth').value = opt('outUnit').value === 'in' ? round(w / 25.4, 2) : round(w * 25.4, 1);
        render();
    });

    $('[data-download-zip]', root).addEventListener('click', async () => {
        if (!result || !(await gate(root))) return;
        const enc = new TextEncoder();
        const stencil = style() === 'stencil';
        const base = baseName(source.name);
        const files = [];
        for (const [i, layer] of result.layers.entries()) {
            const name = `${base}-${stencil ? 'stencil' : 'layer'}-${i + 1}`;
            const svg = layerSvg(layer, i);
            files.push({ name: `${name}.svg`, data: enc.encode(svg) });
            files.push({ name: `${name}.dxf`, data: enc.encode(layerDxf(layer, i)) });
            files.push({ name: `${name}.png`, data: await pngOf(svg) });
        }
        files.push({ name: `${base}-preview.svg`, data: enc.encode(compositeSvg(false)) });
        const lines = [
            `Made with the MakerDownloads stencil maker (${location.origin}${location.pathname})`,
            '',
            `Artwork width: ${opt('outWidth').value} ${opt('outUnit').value}`,
            stencil ? `Base coat: ${hex(result.base)} over the whole area.` : `Base piece: ${hex(result.base)}, a full rectangle.`,
            ...result.layers.map((l, i) => `${stencil ? 'Stencil' : 'Layer'} ${i + 1}: ${hex(l.color)}`),
            '',
            stencil ? 'Paint lightest to darkest: base coat, then stencil 1, 2, 3 and so on.' : 'Stack lightest to darkest: base piece at the bottom, then layer 1, 2, 3 and so on.',
            opt('border').checked ? 'The four small corner holes line up every layer: pin or tape through them.' : '',
        ];
        files.push({ name: 'read-me.txt', data: enc.encode(lines.join('\r\n')) });
        download(makeZip(files), `${base}-${stencil ? 'stencils' : 'layers'}.zip`);
    });

    sync();
}
