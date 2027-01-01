// Inch and millimetre converter with fractions (1/16, 1/32, 1/64) for makers.
import { $ } from './common.js';

/** "1 3/8", "3/4", "1.25" or "1-3/8" -> inches (number), or NaN. */
export function parseInches(text) {
    const s = String(text).trim().replace(/["”]|in(ch(es)?)?$/i, '').trim();
    let m = s.match(/^(\d+(?:\.\d+)?)?[\s-]*(\d+)\/(\d+)$/);
    if (m) return (m[1] ? Number(m[1]) : 0) + Number(m[2]) / Number(m[3]);
    m = s.match(/^\d*\.?\d+$/);
    return m ? Number(s) : NaN;
}

/** Nearest fraction with the given denominator, reduced: 1.375 -> "1 3/8". */
export function toFraction(inches, denominator = 64) {
    const sign = inches < 0 ? '-' : '';
    let n = Math.round(Math.abs(inches) * denominator);
    const whole = Math.floor(n / denominator);
    let num = n - whole * denominator;
    let den = denominator;
    while (num && num % 2 === 0 && den % 2 === 0) { num /= 2; den /= 2; }
    if (!num) return `${sign}${whole}`;
    return `${sign}${whole ? `${whole} ` : ''}${num}/${den}`;
}

export default function init(root) {
    const mm = $('[name=mm]', root); const inch = $('[name=inch]', root);
    const denom = $('[name=denominator]', root); const info = $('[data-result]', root);
    root.querySelector('[data-loading]')?.remove();
    const show = (inches) => {
        if (!Number.isFinite(inches)) { info.textContent = ''; return; }
        const d = Number(denom.value);
        const frac = toFraction(inches, d);
        const off = (inches - parseInches(frac)) * 25.4;
        info.textContent = `${(inches * 25.4).toFixed(3)} mm = ${inches.toFixed(4)} in ≈ ${frac}″ (nearest 1/${d}, ${off >= 0 ? '+' : '−'}${Math.abs(off).toFixed(3)} mm)`;
    };
    mm.addEventListener('input', () => { const v = Number(mm.value) / 25.4; inch.value = Number.isFinite(v) && mm.value !== '' ? String(Math.round(v * 10000) / 10000) : ''; show(v); });
    inch.addEventListener('input', () => { const v = parseInches(inch.value); mm.value = Number.isFinite(v) ? String(Math.round(v * 25.4 * 1000) / 1000) : ''; show(v); });
    denom.addEventListener('change', () => show(parseInches(inch.value)));
}
