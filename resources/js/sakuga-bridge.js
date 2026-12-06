/**
 * DEMOVERSE ⇄ Sakuga VFX bridge.
 *
 * The Sakuga components (public/sakuga/*.js) are loaded as plain classic scripts and never modified.
 * This module only *listens* to their documented events and calls their documented methods:
 *   sakuga-button  → click, .done(), [disabled]
 *   sakuga-input   → input/change, .value  (form-associated; Enter does not submit by itself — handled here)
 *   sakuga-tabs    → change (event.detail.value) — panels are ours
 *   sakuga-toast   → .show(message)
 *
 * Conventions used by Blade views:
 *   <form data-dv-ajax>                      submit via fetch; 422 errors fill [data-error-for="field"];
 *                                            success → submit button .done() + toast + optional redirect.
 *   <sakuga-button data-href="/x">           navigate after the impact frame.
 *   <sakuga-button data-dv-action="/url" data-method="POST" [data-confirm="…"]>
 *                                            fetch; success → .done() + toast + `dv:action` event (detail = JSON).
 *   <sakuga-tabs data-dv-tabs="group" [data-dv-tabs-url]> + <div data-tab-panel="group:value">
 */

const reduceMotion = () =>
    matchMedia('(prefers-reduced-motion: reduce)').matches ||
    document.documentElement.classList.contains('dv-reduce-motion');

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

export class RequestError extends Error {
    constructor(message, status, data) {
        super(message);
        this.status = status;
        this.data = data;
    }
}

function messageForFailure(status, data) {
    if (status === 419) return 'Your session expired. Refresh the page and try again.';
    if (status === 401) return 'Please sign in to continue.';
    if (status === 403) return data?.message && data.message !== 'This action is unauthorized.' ? data.message : "You don't have permission to do that.";
    if (status === 404) return 'That item no longer exists.';
    if (status === 429) return 'Too many attempts. Please wait a moment and try again.';
    if (status === 422) return data?.message || 'Please check the highlighted fields.';
    if (status >= 500) return 'Something went wrong on our side. Please try again.';
    return data?.message || 'Something went wrong. Please try again.';
}

/**
 * fetch() wrapper: sends CSRF + Accept JSON, throws RequestError with a friendly message on failure.
 */
export async function request(url, { method = 'POST', body = null, headers = {} } = {}) {
    const isForm = body instanceof FormData;
    let response;

    try {
        response = await fetch(url, {
            method,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
                ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
                ...headers,
            },
            body: body && !isForm && typeof body !== 'string' ? JSON.stringify(body) : body,
        });
    } catch {
        throw new RequestError('Network error — check your connection and try again.', 0, null);
    }

    let data = null;
    try {
        data = await response.json();
    } catch {
        data = null;
    }

    if (response.status === 401 && !data?.redirect) {
        data = { ...(data ?? {}), redirect: '/login' };
    }

    if (!response.ok) {
        throw new RequestError(messageForFailure(response.status, data), response.status, data);
    }

    return data ?? {};
}

/* ---------------------------------------------------------------- toasts */

let errorTimer = null;

/**
 * Success / info feedback uses the Sakuga toast (its check icon + landing animation mean "it worked").
 * Failures use a separate, calm alert — a success animation must never play for an error.
 */
export function toast(message, type = 'success') {
    if (!message) return;

    if (type === 'error') {
        errorToast(message);
        return;
    }

    const el = document.getElementById('dv-toast');
    if (el && customElements.get('sakuga-toast') && typeof el.show === 'function') {
        el.show(message);
    } else {
        errorToast(message, 'info');
    }
}

export function errorToast(message, tone = 'error') {
    const el = document.getElementById('dv-error-toast');
    if (!el) return;
    el.querySelector('[data-message]').textContent = message;
    el.dataset.tone = tone;
    el.hidden = false;
    clearTimeout(errorTimer);
    errorTimer = setTimeout(() => (el.hidden = true), 7000);
}

/* --------------------------------------------------------------- confirm */

/**
 * Accessible confirmation dialog (native <dialog>, focus is trapped by the browser).
 * Resolves true when confirmed.
 */
export function confirmDialog({ title = 'Are you sure?', body = '', confirmLabel = 'Confirm', danger = true } = {}) {
    return new Promise((resolve) => {
        const dialog = document.getElementById('dv-confirm');
        if (!dialog || typeof dialog.showModal !== 'function') {
            resolve(window.confirm(title));
            return;
        }

        dialog.querySelector('[data-title]').textContent = title;
        dialog.querySelector('[data-body]').textContent = body;
        dialog.querySelector('[data-body]').hidden = !body;
        // Plain buttons here: a native modal <dialog> sits in the top layer, above the Sakuga effects canvas.
        const ok = dialog.querySelector('[data-confirm]');
        ok.textContent = confirmLabel;
        ok.classList.toggle('btn-danger', danger);
        ok.classList.toggle('btn-primary', !danger);

        const finish = (value) => {
            dialog.removeEventListener('close', onClose);
            ok.removeEventListener('click', onOk);
            if (dialog.open) dialog.close();
            resolve(value);
        };
        const onOk = () => finish(true);
        const onClose = () => finish(false);

        ok.addEventListener('click', onOk);
        dialog.addEventListener('close', onClose);
        dialog.showModal();
    });
}

/* ------------------------------------------------------------ navigation */

function navigate(url, delay = 0) {
    if (!url) return;
    if (reduceMotion() || delay === 0) {
        window.location.assign(url);
    } else {
        setTimeout(() => window.location.assign(url), delay);
    }
}

/* ----------------------------------------------------------- ajax forms */

function clearErrors(form) {
    form.querySelectorAll('[data-error-for]').forEach((el) => (el.textContent = ''));
    form.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    form.querySelectorAll('[aria-invalid="true"]').forEach((el) => el.removeAttribute('aria-invalid'));
}

function showErrors(form, errors) {
    let first = null;

    for (const [key, messages] of Object.entries(errors ?? {})) {
        const base = key.split('.')[0];
        const message = Array.isArray(messages) ? messages[0] : String(messages);
        const target =
            form.querySelector(`[data-error-for="${CSS.escape(key)}"]`) ||
            form.querySelector(`[data-error-for="${CSS.escape(base)}"]`);

        if (target && !target.textContent) target.textContent = message;

        const field =
            form.querySelector(`[name="${CSS.escape(key)}"]`) ||
            form.querySelector(`[name="${CSS.escape(base)}"]`) ||
            form.querySelector(`[name="${CSS.escape(base)}[]"]`);

        if (field) {
            if (field.tagName.startsWith('SAKUGA-')) field.classList.add('is-invalid');
            else field.setAttribute('aria-invalid', 'true');
            first ??= field;
        }
    }

    first?.focus?.();
}

function submitButtonsOf(form) {
    return [...form.querySelectorAll('sakuga-button[type="submit"], button[type="submit"]')];
}

async function handleAjaxSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-dv-ajax')) return;

    event.preventDefault();
    if (form.dataset.busy === '1') return;

    const submitter = form._dvSubmitter ?? submitButtonsOf(form)[0] ?? null;
    form._dvSubmitter = null;

    clearErrors(form);
    form.dataset.busy = '1';
    form.setAttribute('aria-busy', 'true');
    const buttons = submitButtonsOf(form);
    buttons.forEach((b) => b.setAttribute('disabled', ''));

    try {
        const data = await request(form.action, { method: 'POST', body: new FormData(form) });

        // Success confirmation only after the server confirmed the write.
        if (submitter?.tagName === 'SAKUGA-BUTTON' && typeof submitter.done === 'function') submitter.done();
        if (data.message) toast(data.message);

        form.dispatchEvent(new CustomEvent('dv:success', { bubbles: true, detail: data }));

        if (form.hasAttribute('data-dv-reset')) resetForm(form);
        if (data.redirect) navigate(data.redirect, 900);
    } catch (error) {
        if (error.status === 422 && error.data?.errors) {
            showErrors(form, error.data.errors);
            errorToast(error.data.message && !error.data.message.includes('(and') ? error.data.message : 'Please fix the highlighted fields.');
        } else {
            errorToast(error.message);
            if (error.data?.redirect) navigate(error.data.redirect, 1200);
        }
        form.dispatchEvent(new CustomEvent('dv:error', { bubbles: true, detail: error }));
    } finally {
        delete form.dataset.busy;
        form.removeAttribute('aria-busy');
        buttons.forEach((b) => b.removeAttribute('disabled'));
    }
}

function resetForm(form) {
    form.reset();
    form.querySelectorAll('sakuga-input').forEach((el) => {
        if (el.getAttribute('type') !== 'hidden') el.value = '';
    });
}

/* --------------------------------------------------------- native forms */

function handleNativeSubmit(event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.hasAttribute('data-dv-ajax') || event.defaultPrevented) return;
    if (form.dataset.busy === '1') {
        event.preventDefault();
        return;
    }
    // Prevent double submits while the page navigates.
    form.dataset.busy = '1';
    submitButtonsOf(form).forEach((b) => b.setAttribute('disabled', ''));
    window.addEventListener('pageshow', () => {
        delete form.dataset.busy;
        submitButtonsOf(form).forEach((b) => b.removeAttribute('disabled'));
    }, { once: true });
}

/* ------------------------------------------------------- action buttons */

async function handleAction(el) {
    if (el.hasAttribute('disabled') || el.dataset.busy === '1') return;

    if (el.dataset.confirm) {
        const ok = await confirmDialog({
            title: el.dataset.confirm,
            body: el.dataset.confirmBody ?? '',
            confirmLabel: el.dataset.confirmLabel ?? 'Confirm',
            danger: el.dataset.confirmDanger !== 'false',
        });
        if (!ok) return;
    }

    el.dataset.busy = '1';
    el.setAttribute('aria-busy', 'true');
    const method = (el.dataset.method || 'POST').toUpperCase();
    let body = null;
    if (el.dataset.payload) {
        try {
            body = JSON.parse(el.dataset.payload);
        } catch {
            body = null;
        }
    }

    try {
        const data = await request(el.dataset.dvAction, { method, body });
        if (el.tagName === 'SAKUGA-BUTTON' && typeof el.done === 'function' && data.done !== false) el.done();
        if (data.message && !el.hasAttribute('data-silent')) toast(data.message);
        el.dispatchEvent(new CustomEvent('dv:action', { bubbles: true, detail: data }));
        if (data.redirect) navigate(data.redirect, 700);
        else if (el.hasAttribute('data-reload')) navigate(window.location.href, 700);
    } catch (error) {
        errorToast(error.message);
        el.dispatchEvent(new CustomEvent('dv:action-error', { bubbles: true, detail: error }));
        if (error.data?.redirect) navigate(error.data.redirect, 1200);
    } finally {
        delete el.dataset.busy;
        el.removeAttribute('aria-busy');
    }
}

/* ------------------------------------------------------------------ tabs */

function bindTabs(root = document) {
    root.querySelectorAll('sakuga-tabs[data-dv-tabs]').forEach((tabs) => {
        if (tabs._dvBound) return;
        tabs._dvBound = true;
        const group = tabs.dataset.dvTabs;

        tabs.addEventListener('change', (event) => {
            const value = event.detail?.value;
            if (!value) return;

            document.querySelectorAll(`[data-tab-panel^="${CSS.escape(group)}:"]`).forEach((panel) => {
                const active = panel.dataset.tabPanel === `${group}:${value}`;
                panel.hidden = !active;
                if (active) panel.dispatchEvent(new CustomEvent('dv:tab-shown', { bubbles: true, detail: { value } }));
            });

            if (tabs.hasAttribute('data-dv-tabs-url')) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', value);
                window.history.replaceState(window.history.state, '', url);
            }
        });
    });
}

/* --------------------------------------------------------------- install */

export function installBridge() {
    // Remember which sakuga submit button was used, and send its name/value like a native submitter.
    document.addEventListener(
        'click',
        (event) => {
            const button = event.target.closest?.('sakuga-button[type="submit"]');
            if (!button || button.hasAttribute('disabled')) return;
            const form = button.closest('form');
            if (!form) return;
            form._dvSubmitter = button;
            form.querySelectorAll('input[data-dv-submitter]').forEach((input) => input.remove());
            if (button.getAttribute('name')) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = button.getAttribute('name');
                hidden.value = button.getAttribute('value') ?? '';
                hidden.dataset.dvSubmitter = '';
                form.append(hidden);
            }
        },
        true,
    );

    // <form data-dv-confirm="Delete this project?" data-dv-confirm-body="…"> asks before submitting.
    document.addEventListener(
        'submit',
        async (event) => {
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || !form.dataset.dvConfirm || form._dvConfirmed) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            const ok = await confirmDialog({
                title: form.dataset.dvConfirm,
                body: form.dataset.dvConfirmBody ?? '',
                confirmLabel: form.dataset.dvConfirmLabel ?? 'Delete',
                danger: form.dataset.dvConfirmDanger !== 'false',
            });
            if (!ok) return;
            form._dvConfirmed = true;
            form.requestSubmit();
            form._dvConfirmed = false;
        },
        true,
    );

    document.addEventListener('submit', handleAjaxSubmit);
    document.addEventListener('submit', handleNativeSubmit);

    document.addEventListener('click', (event) => {
        const nav = event.target.closest?.('sakuga-button[data-href]');
        if (nav && !nav.hasAttribute('disabled')) {
            navigate(nav.dataset.href, 320);
            return;
        }

        const action = event.target.closest?.('[data-dv-action]');
        if (action) {
            event.preventDefault();
            handleAction(action);
        }
    });

    // sakuga-input renders its <input> in a shadow root, so Enter does not submit the outer form by itself.
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' || event.isComposing) return;
        const host = event.target;
        if (host?.tagName !== 'SAKUGA-INPUT') return;
        const form = host.closest('form');
        if (!form) return;
        event.preventDefault();
        form.requestSubmit();
    });

    // Close buttons for the error toast.
    document.addEventListener('click', (event) => {
        if (event.target.closest?.('[data-dismiss-error-toast]')) {
            document.getElementById('dv-error-toast').hidden = true;
        }
    });

    const boot = () => {
        bindTabs();
        // Flash messages rendered by the server after a redirect.
        const flash = document.getElementById('dv-flash');
        if (flash) {
            const { success, error } = flash.dataset;
            if (error) errorToast(error);
            if (success) customElements.whenDefined('sakuga-toast').then(() => setTimeout(() => toast(success), 250));
        }
    };

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
    else boot();

    window.DV = { toast, errorToast, request, confirm: confirmDialog, bindTabs, navigate };
}
