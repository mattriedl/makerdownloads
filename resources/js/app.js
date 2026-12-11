// Small progressive enhancements. Every page works without JavaScript.

// Mobile menu and category drawer toggles: <button data-toggle="target-id">
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-toggle]');
    if (!button) return;
    const target = document.getElementById(button.dataset.toggle);
    if (!target) return;
    const open = target.hasAttribute('hidden');
    target.toggleAttribute('hidden', !open);
    button.setAttribute('aria-expanded', String(open));
});

// Dialogs: <button data-open-dialog="id"> and <button data-close-dialog>
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-open-dialog]');
    if (opener) {
        document.getElementById(opener.dataset.openDialog)?.showModal();
        return;
    }
    const closer = event.target.closest('[data-close-dialog]');
    if (closer) closer.closest('dialog')?.close();
});

// Cookie notice: remembered per browser.
const notice = document.getElementById('cookie-notice');
if (notice) {
    let seen = false;
    try {
        seen = localStorage.getItem('cookie-notice') === '1';
    } catch {}
    if (!seen) notice.removeAttribute('hidden');
    notice.querySelector('button')?.addEventListener('click', () => {
        try {
            localStorage.setItem('cookie-notice', '1');
        } catch {}
        notice.setAttribute('hidden', '');
    });
}

// Download countdown: counts down, draws the ring, then reveals the real link.
const countdown = document.querySelector('[data-countdown]');
if (countdown) {
    const total = Number(countdown.dataset.countdown) || 0;
    const ring = countdown.querySelector('[data-ring]');
    const number = countdown.querySelector('[data-seconds]');
    // Theme-specific progress displays: a bar (Studio), segments and steps (Graphite).
    const meter = countdown.querySelector('[data-meter]');
    const conic = countdown.querySelector('[data-conic]');
    const segments = [...countdown.querySelectorAll('[data-segments] > *')];
    const steps = [...countdown.querySelectorAll('[data-step]')];
    const ready = document.querySelectorAll('[data-ready]');
    const waiting = document.querySelectorAll('[data-waiting]');
    const circumference = ring ? Number(ring.getAttribute('stroke-dasharray')) : 0;
    let left = total;

    const draw = () => {
        if (number) number.textContent = String(left);
        if (ring && total > 0) ring.style.strokeDashoffset = String(circumference * (left / total));
        const done = total > 0 ? (total - left) / total : 1;
        if (meter) meter.style.width = `${done * 100}%`;
        if (conic) conic.style.setProperty('--p', `${done * 360}deg`);
        const lit = Math.round(done * segments.length);
        segments.forEach((seg, i) => {
            seg.classList.toggle('bg-brand', i < lit);
            seg.classList.toggle('bg-raised', i >= lit);
        });
        // Each step is done once the countdown passes its share; the next one shows as in progress.
        let current = false;
        steps.forEach((step) => {
            const finished = done >= Number(step.dataset.step) - 1e-6;
            step.setAttribute('data-state', finished ? 'done' : current ? 'todo' : 'active');
            if (!finished) current = true;
        });
    };

    const finish = () => {
        waiting.forEach((el) => el.setAttribute('hidden', ''));
        ready.forEach((el) => el.removeAttribute('hidden'));
        document.querySelector('[data-ready] a')?.focus();
    };

    draw();
    if (total <= 0) {
        finish();
    } else {
        const timer = setInterval(() => {
            // Only count while the tab is visible, so the ads on the page are actually seen.
            if (document.visibilityState !== 'visible') return;
            left -= 1;
            draw();
            if (left <= 0) {
                clearInterval(timer);
                finish();
            }
        }, 1000);
    }
}

// Content protection (setting "content_protection"; never for staff): blocks the context menu,
// dragging images out, and the usual view-source/devtools shortcuts. Only a deterrent: the
// download rules are enforced on the server. Form fields keep their normal menu for pasting.
if (document.body.hasAttribute('data-protect')) {
    document.addEventListener('contextmenu', (event) => {
        if (!event.target.closest('input, textarea, [contenteditable]')) event.preventDefault();
    });
    document.addEventListener('dragstart', (event) => {
        if (event.target.closest('img, a')) event.preventDefault();
    });
    document.addEventListener('keydown', (event) => {
        const key = event.key.toLowerCase();
        const mod = event.ctrlKey || event.metaKey;
        const blocked = key === 'f12'
            || (mod && (key === 'u' || key === 's'))
            || (mod && (event.shiftKey || event.altKey) && ['i', 'j', 'c'].includes(key));
        if (blocked) event.preventDefault();
    });
}

// Screenshot gallery: thumbnails switch the large image, arrows and keys step through, click opens full screen.
document.querySelectorAll('[data-gallery]').forEach((gallery) => {
    const thumbs = [...gallery.querySelectorAll('[data-gallery-thumb]')];
    const main = gallery.querySelector('[data-gallery-main]');
    const index = gallery.querySelector('[data-gallery-index]');
    const dialog = gallery.querySelector('[data-gallery-dialog]');
    const full = gallery.querySelector('[data-gallery-full]');
    let current = 0;

    const show = (i) => {
        if (!thumbs.length) return;
        current = (i + thumbs.length) % thumbs.length;
        const t = thumbs[current];
        main.src = t.dataset.large;
        main.alt = t.dataset.alt;
        if (full && dialog?.open) { full.src = t.dataset.full; full.alt = t.dataset.alt; }
        if (index) index.textContent = String(current + 1);
        thumbs.forEach((el, n) => {
            el.classList.toggle('border-brand', n === current);
            el.classList.toggle('border-transparent', n !== current);
            n === current ? el.setAttribute('aria-current', 'true') : el.removeAttribute('aria-current');
        });
    };

    thumbs.forEach((t, n) => t.addEventListener('click', (e) => { e.preventDefault(); show(n); }));
    gallery.querySelectorAll('[data-gallery-prev]').forEach((b) => b.addEventListener('click', () => show(current - 1)));
    gallery.querySelectorAll('[data-gallery-next]').forEach((b) => b.addEventListener('click', () => show(current + 1)));
    gallery.querySelector('[data-gallery-open]')?.addEventListener('click', () => {
        if (!dialog || !full) return;
        full.src = thumbs[current].dataset.full;
        full.alt = thumbs[current].dataset.alt;
        dialog.showModal();
    });
    gallery.querySelector('[data-gallery-close]')?.addEventListener('click', () => dialog.close());
    dialog?.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
    dialog?.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowLeft') show(current - 1);
        if (e.key === 'ArrowRight') show(current + 1);
    });
});
