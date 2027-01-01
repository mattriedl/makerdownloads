// CNC feeds and speeds calculator: feed rate from RPM, flutes and chip load (and the reverse).
import { $ } from './common.js';

export function feedRate(rpm, flutes, chipload) { return rpm * flutes * chipload; }
export function chipLoad(feed, rpm, flutes) { return feed / (rpm * flutes); }
/** Surface speed: metres per minute for a diameter in mm, or feet per minute for inches. */
export function surfaceSpeed(rpm, diameter, unit) { return unit === 'in' ? (rpm * Math.PI * diameter) / 12 : (rpm * Math.PI * diameter) / 1000; }
export function rpmForSurface(speed, diameter, unit) { return unit === 'in' ? (speed * 12) / (Math.PI * diameter) : (speed * 1000) / (Math.PI * diameter); }

export default function init(root) {
    const form = $('[data-options]', root);
    const out = $('[data-result]', root);
    const opt = (n) => form.elements[n];
    root.querySelector('[data-loading]')?.remove();
    const fmt = (v, p = 0) => (Number.isFinite(v) ? v.toLocaleString(undefined, { maximumFractionDigits: p, minimumFractionDigits: p }) : '–');

    const render = () => {
        const unit = opt('unit').value;
        root.querySelectorAll('[data-unit]').forEach((el) => { el.textContent = unit === 'in' ? 'in' : 'mm'; });
        root.querySelectorAll('[data-speed-unit]').forEach((el) => { el.textContent = unit === 'in' ? 'ft/min (SFM)' : 'm/min'; });
        const d = Number(opt('diameter').value); const z = Number(opt('flutes').value); const rpm = Number(opt('rpm').value);
        const mode = form.elements.mode.value;
        root.querySelectorAll('[data-show-for]').forEach((el) => { el.hidden = el.dataset.showFor !== mode; });
        const per = unit === 'in' ? 'in/min' : 'mm/min';
        const lines = [];
        if (mode === 'feed') {
            const cl = Number(opt('chipload').value);
            const f = feedRate(rpm, z, cl);
            lines.push(`Feed rate: ${fmt(f, unit === 'in' ? 1 : 0)} ${per}`);
            if (unit === 'in') lines.push(`That's ${fmt(f * 25.4, 0)} mm/min.`); else lines.push(`That's ${fmt(f / 25.4, 1)} in/min.`);
        } else {
            const feed = Number(opt('feed').value);
            const cl = chipLoad(feed, rpm, z);
            lines.push(`Chip load: ${fmt(cl, unit === 'in' ? 4 : 3)} ${unit} per tooth`);
        }
        if (d > 0 && rpm > 0) lines.push(`Surface speed: ${fmt(surfaceSpeed(rpm, d, unit), 0)} ${unit === 'in' ? 'ft/min (SFM)' : 'm/min'}`);
        out.replaceChildren(...lines.map((t, i) => { const p = document.createElement('p'); p.textContent = t; if (!i) p.className = 'font-display text-2xl font-semibold'; return p; }));
    };
    form.addEventListener('input', render);
    render();
}
