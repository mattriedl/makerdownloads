// Cookie consent manager (App\Support\Consent). Optional scripts and embeds are printed inert as
// <script type="text/plain" data-consent="analytics" data-src="..."> and switched on here once the
// visitor's choice allows their category. Google tags also get Consent Mode v2 signals.
//
// The choice is kept in a first-party cookie for six months:
//   site_consent=<version>.<id>.<f><a><d>.<gpc>.<unix time>.<method>  e.g. 1.9b2c….011.0.1765400000.custom
// (f = functional, a = analytics, d = advertising, 1 = allowed).

const configEl = document.getElementById('consent-config');

if (configEl) {
    const config = JSON.parse(configEl.textContent || '{}');
    const categories = config.categories || ['functional', 'analytics', 'advertising'];
    const codes = { functional: 'f', analytics: 'a', advertising: 'd' };

    // Opt-in (EEA, UK, Switzerland) or opt-out. The server knows from Cloudflare's country header;
    // without it, a European time zone means opt-in.
    const timeZone = (() => {
        try {
            return Intl.DateTimeFormat().resolvedOptions().timeZone || '';
        } catch {
            return '';
        }
    })();
    const region = config.region || (/^(Europe\/|Atlantic\/(Reykjavik|Canary|Madeira|Azores|Faroe))/.test(timeZone) ? 'optin' : 'optout');
    // Global Privacy Control: an opt-out of selling or sharing, honoured as "no advertising".
    const gpc = navigator.globalPrivacyControl === true || config.gpc === true;

    const read = () => {
        const raw = document.cookie.split('; ').find((c) => c.startsWith(`${config.cookie}=`));
        if (!raw) return null;
        const [version, id, flags, savedGpc, time, method] = decodeURIComponent(raw.split('=')[1]).split('.');
        if (Number(version) !== config.version || !flags || flags.length !== categories.length) return null;
        const choices = {};
        categories.forEach((cat, i) => { choices[cat] = flags[i] === '1'; });
        return { id, choices, gpc: savedGpc === '1', time: Number(time), method };
    };

    const uuid = () => (crypto.randomUUID ? crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (crypto.getRandomValues(new Uint8Array(1))[0] & 15);
            return (c === 'x' ? r : (r & 3) | 8).toString(16);
        }));

    const defaults = () => {
        const choices = {};
        categories.forEach((cat) => { choices[cat] = region === 'optout'; });
        if (gpc) choices.advertising = false;
        return choices;
    };

    let saved = read();
    // A GPC signal that started after the choice was saved still turns advertising off.
    if (saved && gpc && !saved.gpc) saved.choices.advertising = false;
    let state = saved ? { ...saved.choices } : defaults();

    // ---- Google Consent Mode v2 -----------------------------------------------------------
    window.dataLayer = window.dataLayer || [];
    window.gtag = window.gtag || function gtag() { window.dataLayer.push(arguments); };
    const googleState = (s) => ({
        ad_storage: s.advertising ? 'granted' : 'denied',
        ad_user_data: s.advertising ? 'granted' : 'denied',
        ad_personalization: s.advertising ? 'granted' : 'denied',
        analytics_storage: s.analytics ? 'granted' : 'denied',
        functionality_storage: s.functional ? 'granted' : 'denied',
        personalization_storage: s.functional ? 'granted' : 'denied',
        security_storage: 'granted',
    });
    window.gtag('consent', 'default', googleState(state));
    window.gtag('set', 'ads_data_redaction', !state.advertising);

    // ---- Switching on scripts and embeds ---------------------------------------------------
    // Scripts run in page order; an external script without async is waited for, so inline code
    // that depends on it still works.
    let queue = Promise.resolve();
    const activate = () => {
        document.querySelectorAll('script[type="text/plain"][data-consent]').forEach((old) => {
            if (!state[old.dataset.consent]) return;
            old.removeAttribute('data-consent');
            queue = queue.then(() => new Promise((resolve) => {
                const s = document.createElement('script');
                for (const { name, value } of [...old.attributes]) {
                    if (name === 'type' || name === 'data-type' || name === 'data-src') continue;
                    s.setAttribute(name, value);
                }
                if (old.dataset.type) s.type = old.dataset.type;
                const src = old.dataset.src;
                if (src) {
                    s.src = src;
                    const wait = !old.hasAttribute('async') && !old.hasAttribute('defer');
                    if (wait) {
                        s.async = false;
                        s.onload = s.onerror = () => resolve();
                    } else {
                        resolve();
                    }
                } else {
                    s.text = old.text;
                    resolve();
                }
                old.replaceWith(s);
            }));
        });
        document.querySelectorAll('iframe[data-consent][data-src]').forEach((frame) => {
            if (state[frame.dataset.consent]) load(frame);
        });
        document.querySelectorAll('[data-consent-placeholder]').forEach((el) => {
            if (state[el.dataset.consentPlaceholder]) el.setAttribute('hidden', '');
        });
    };
    const load = (frame) => {
        frame.src = frame.dataset.src;
        frame.removeAttribute('data-src');
    };

    // One video at a time without changing the saved choice ("Play video" on a placeholder).
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-consent-load]');
        if (!button) return;
        const box = button.closest('[data-consent-embed]');
        const frame = box?.querySelector('iframe[data-src]');
        if (frame) load(frame);
        box?.querySelector('[data-consent-placeholder]')?.setAttribute('hidden', '');
    });

    // Cookies a category leaves behind on this site, removed when it is switched off.
    const leftovers = {
        analytics: /^(_ga|_gid|_gat|_clck|_clsk|_hj)/,
        advertising: /^(_gcl|_fbp|_fbc|__gads|__gpi|_uet)/,
    };
    const clearCookies = (cat) => {
        const pattern = leftovers[cat];
        if (!pattern) return;
        const host = location.hostname;
        const domains = ['', host, `.${host}`, `.${host.split('.').slice(-2).join('.')}`];
        document.cookie.split('; ').map((c) => c.split('=')[0]).filter((name) => pattern.test(name)).forEach((name) => {
            domains.forEach((d) => {
                document.cookie = `${name}=; Max-Age=0; path=/${d ? `; domain=${d}` : ''}`;
            });
        });
    };

    const banner = document.getElementById('consent-banner');
    const dialog = document.getElementById('consent-dialog');

    const save = (choices, method) => {
        const before = state;
        state = { ...choices };
        const id = saved?.id || uuid();
        const flags = categories.map((cat) => (state[cat] ? '1' : '0')).join('');
        const time = Math.floor(Date.now() / 1000);
        const secure = location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${config.cookie}=${[config.version, id, flags, gpc ? 1 : 0, time, method].join('.')}; Max-Age=${config.days * 86400}; path=/; SameSite=Lax${secure}`;
        saved = { id, choices: { ...state }, gpc, time, method };

        window.gtag('consent', 'update', googleState(state));
        window.gtag('set', 'ads_data_redaction', !state.advertising);
        window.dataLayer.push({
            event: 'consent_update',
            consent_functional: state.functional,
            consent_analytics: state.analytics,
            consent_advertising: state.advertising,
        });

        // A record of the choice for the site's consent log. Best effort.
        try {
            fetch(config.log, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ id, version: config.version, method, choices: state, region }),
                keepalive: true,
                credentials: 'same-origin',
            }).catch(() => {});
        } catch {}

        banner?.setAttribute('hidden', '');
        if (dialog?.open) dialog.close();

        // Scripts that already ran can't be unloaded: clear what they left and reload the page.
        const withdrawn = categories.filter((cat) => before[cat] && !state[cat]);
        if (withdrawn.length && document.querySelector('[data-consent-ran]')) {
            withdrawn.forEach(clearCookies);
            location.reload();
            return;
        }
        withdrawn.forEach(clearCookies);
        activate();
        markRan();
    };

    // Remember which categories have run scripts on this page, so a withdrawal knows to reload.
    const markRan = () => {
        if (categories.some((cat) => state[cat])) document.documentElement.setAttribute('data-consent-ran', '');
    };

    const all = (value) => Object.fromEntries(categories.map((cat) => [cat, value]));
    const fromForm = () => Object.fromEntries(categories.map((cat) => [cat, !!dialog?.querySelector(`[name="consent-${cat}"]`)?.checked]));

    const openDialog = (mode) => {
        if (!dialog) return;
        categories.forEach((cat) => {
            const box = dialog.querySelector(`[name="consent-${cat}"]`);
            if (box) box.checked = !!state[cat];
        });
        dialog.querySelector('[data-consent-gpc]')?.toggleAttribute('hidden', !gpc);
        dialog.querySelector('[data-consent-optout-note]')?.toggleAttribute('hidden', mode !== 'optout');
        dialog.showModal();
        (mode === 'optout' ? dialog.querySelector('[data-consent-action="opt_out"]') : dialog.querySelector('[name="consent-functional"]'))?.focus();
    };

    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-consent-open]');
        if (opener) {
            event.preventDefault();
            openDialog(opener.dataset.consentOpen);
            return;
        }
        const button = event.target.closest('[data-consent-action]');
        if (!button) return;
        event.preventDefault();
        const action = button.dataset.consentAction;
        if (action === 'accept_all') save(all(true), action);
        else if (action === 'reject_all') save(all(false), action);
        else if (action === 'custom') save(fromForm(), action);
        else if (action === 'opt_out') save({ ...state, advertising: false }, action);
        else if (action === 'customize') openDialog();
        else if (action === 'close') dialog?.close();
    });

    if (banner) {
        banner.querySelectorAll('[data-consent-region]').forEach((el) => {
            el.toggleAttribute('hidden', el.dataset.consentRegion !== region);
        });
        if (!saved) banner.removeAttribute('hidden');
    }
    document.documentElement.dataset.consentRegion = region;

    activate();
    markRan();

    window.siteConsent = {
        get: () => ({ ...state }),
        region,
        gpc,
        open: openDialog,
    };
}
