// 3D print cost calculator: filament weight or length, material cost and electricity.
import { $ } from './common.js';

/** Grams of filament for a length in metres, diameter in mm and density in g/cm³. */
export function gramsForLength(metres, diameterMm, density) {
    const r = diameterMm / 20; // mm -> cm, radius
    return Math.PI * r * r * metres * 100 * density;
}
export function metresForGrams(grams, diameterMm, density) {
    return grams / gramsForLength(1, diameterMm, density);
}

export default function init(root) {
    const form = $('[data-options]', root);
    const out = $('[data-result]', root);
    const opt = (n) => form.elements[n];
    root.querySelector('[data-loading]')?.remove();
    const money = (v) => (Number.isFinite(v) ? v.toFixed(2) : '–');

    const sync = () => {
        const m = opt('material').value;
        if (m !== 'custom') opt('density').value = m;
    };
    const render = () => {
        const dia = Number(opt('diameter').value); const rho = Number(opt('density').value);
        const amount = Number(opt('amount').value); const by = opt('amountUnit').value;
        const grams = by === 'g' ? amount : gramsForLength(amount, dia, rho);
        const metres = by === 'g' ? metresForGrams(amount, dia, rho) : amount;
        const spoolPrice = Number(opt('spoolPrice').value); const spoolGrams = Number(opt('spoolGrams').value);
        const material = spoolGrams > 0 ? (grams / spoolGrams) * spoolPrice : NaN;
        const kwh = (Number(opt('watts').value) / 1000) * Number(opt('hours').value);
        const power = kwh * Number(opt('kwhPrice').value);
        const total = (Number.isFinite(material) ? material : 0) + (Number.isFinite(power) ? power : 0);
        const lines = [
            `Total: ${money(total)}`,
            `Filament: ${grams.toFixed(1)} g, ${metres.toFixed(2)} m, costing ${money(material)}.`,
            `Electricity: ${kwh.toFixed(2)} kWh, costing ${money(power)}.`,
        ];
        out.replaceChildren(...lines.map((t, i) => { const p = document.createElement('p'); p.textContent = t; if (!i) p.className = 'font-display text-2xl font-semibold'; return p; }));
    };
    form.addEventListener('input', (e) => { if (e.target.name === 'material') sync(); if (e.target.name === 'density') opt('material').value = 'custom'; render(); });
    sync();
    render();
}
