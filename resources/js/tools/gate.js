// Fair-use gate before each tool download: asks the server whether this visitor may download now,
// then shows the wait (free users) with a sign-in pitch. Settings come from the page ([data-gate]).

let dialog;

function getDialog() {
    if (dialog) return dialog;
    dialog = document.createElement('dialog');
    dialog.className = 'tool-gate';
    dialog.setAttribute('aria-labelledby', 'tool-gate-title');
    dialog.innerHTML = `
        <div class="tool-gate-body">
            <p id="tool-gate-title" class="font-display text-xl font-semibold" data-title></p>
            <div class="tool-gate-timer" data-timer hidden><span data-seconds></span></div>
            <p class="mt-2 text-sm text-muted" data-text></p>
            <div class="mt-4 flex flex-wrap gap-2" data-actions></div>
        </div>`;
    document.body.append(dialog);
    return dialog;
}

const link = (href, label, primary = false) => {
    const a = document.createElement('a');
    a.href = href;
    a.className = primary ? 'btn-download text-base' : 'btn-quiet';
    a.textContent = label;
    return a;
};

const button = (label, primary = false) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = primary ? 'btn-download text-base' : 'btn-quiet';
    b.textContent = label;
    return b;
};

function open({ title, text, actions = [], seconds = 0 }) {
    const d = getDialog();
    d.querySelector('[data-title]').textContent = title;
    d.querySelector('[data-text]').textContent = text;
    d.querySelector('[data-timer]').hidden = !seconds;
    d.querySelector('[data-seconds]').textContent = seconds;
    const box = d.querySelector('[data-actions]');
    box.replaceChildren(...actions);
    if (!d.open) d.showModal();
    return d;
}

function signInActions(cfg, primaryLabel = 'Sign in free') {
    const actions = [link(cfg.signIn, primaryLabel, true)];
    if (cfg.register) actions.push(link(cfg.register, 'Create a free account'));
    return actions;
}

/** Resolves true when the visitor may download now (after any wait), false if not. */
export async function gate(root, { batch = false } = {}) {
    const holder = root.closest('[data-gate]');
    if (!holder) return true;
    const cfg = JSON.parse(holder.dataset.gate);

    let res;
    try {
        const response = await fetch(cfg.use, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ batch }),
        });
        if (response.status === 429) {
            const close = button('OK');
            close.addEventListener('click', () => getDialog().close());
            open({ title: 'One moment', text: 'That was a lot of downloads in a minute. Please wait a little and try again.', actions: [close] });
            return false;
        }
        res = await response.json();
    } catch {
        res = { allowed: true, wait: cfg.wait, tier: cfg.tier }; // a network blip shouldn't block the visitor
    }

    if (!res.allowed) {
        const close = button('Not now');
        close.addEventListener('click', () => getDialog().close());
        if (res.reason === 'account') {
            open({
                title: 'Download with a free account',
                text: batch
                    ? 'Converting several files at once is free with an account. Sign in or sign up, and you\'ll come back to this page to add your files again.'
                    : `Downloading from the ${cfg.name} is free with an account. Sign in or sign up, and you'll come back to this page to add your file again.`,
                actions: [...signInActions(cfg), close],
            });
        } else if (res.tier === 'guest') {
            open({
                title: "You've used today's free downloads",
                text: `Without an account you get ${res.limit} downloads a day. Sign in free to get ${cfg.accountLimit} a day and a shorter wait.`,
                actions: [...signInActions(cfg), close],
            });
        } else {
            open({ title: "You've reached today's limit", text: `You've used all ${res.limit} of today's downloads. More are available tomorrow.`, actions: [close] });
        }
        return false;
    }

    const wait = Math.max(0, Number(res.wait) || 0);
    if (!wait) return true;

    return new Promise((resolve) => {
        let left = wait;
        const cancel = button('Cancel');
        const actions = res.tier === 'guest' ? [cancel, ...signInActions(cfg, 'Sign in for a shorter wait')] : [cancel];
        const text = res.tier === 'guest'
            ? `Free accounts wait only ${cfg.accountWait} seconds and get ${cfg.accountLimit} downloads a day.${res.remaining != null ? ` You have ${res.remaining} free download${res.remaining === 1 ? '' : 's'} left today.` : ''}`
            : (res.remaining != null ? `${res.remaining} download${res.remaining === 1 ? '' : 's'} left today.` : '');
        const d = open({ title: 'Preparing your download…', text, actions, seconds: left });
        let done = false;
        const finish = (ok) => {
            if (done) return;
            done = true;
            clearInterval(timer);
            d.removeEventListener('close', onClose);
            if (d.open) d.close();
            resolve(ok);
        };
        const onClose = () => finish(false);
        d.addEventListener('close', onClose);
        cancel.addEventListener('click', () => finish(false));
        const timer = setInterval(() => {
            if (document.visibilityState !== 'visible') return; // only count while the page is in view
            left -= 1;
            d.querySelector('[data-seconds]').textContent = Math.max(0, left);
            if (left > 0) return;
            clearInterval(timer);
            d.querySelector('[data-title]').textContent = 'Your download is ready';
            d.querySelector('[data-timer]').hidden = true;
            const go = button('Download now', true);
            go.addEventListener('click', () => finish(true));
            d.querySelector('[data-actions]').replaceChildren(go, ...actions.slice(1));
            go.focus();
        }, 1000);
    });
}
