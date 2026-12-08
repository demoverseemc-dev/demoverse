/**
 * Light / dark / system theme (Alpine component "dvTheme", used by the top-bar switch and Settings).
 *
 * The <head> script in layouts/base applies the theme before the first paint (no flash). Signed-in members'
 * choice is saved to their account (user_settings.theme); guests keep it in this browser only. Light is the
 * default for everyone.
 */
import { errorToast, request } from './sakuga-bridge';

const KEY = 'dv.theme';
const media = window.matchMedia?.('(prefers-color-scheme: dark)');

export function resolvedTheme(preference) {
    return preference === 'dark' || (preference === 'system' && media?.matches) ? 'dark' : 'light';
}

export function applyTheme(preference) {
    const dark = resolvedTheme(preference) === 'dark';
    const root = document.documentElement;
    root.classList.toggle('dark', dark);
    root.dataset.theme = preference;
    root.style.colorScheme = dark ? 'dark' : 'light';
    document.querySelector('meta[name="color-scheme"]')?.setAttribute('content', dark ? 'dark' : 'light');
    window.dispatchEvent(new CustomEvent('dv-theme-changed', { detail: { preference, dark } }));
}

export default function registerTheme(Alpine) {
    // Follow the operating system while "system" is chosen.
    media?.addEventListener?.('change', () => {
        if (document.documentElement.dataset.theme === 'system') applyTheme('system');
    });

    Alpine.data('dvTheme', ({ endpoint = null } = {}) => ({
        preference: document.documentElement.dataset.theme || 'light',
        menu: false,

        init() {
            window.addEventListener('dv-theme-changed', (event) => (this.preference = event.detail.preference));
        },

        async choose(preference) {
            const previous = this.preference;
            this.preference = preference;
            applyTheme(preference);
            try {
                localStorage.setItem(KEY, preference);
            } catch {
                /* private mode: the account setting still applies */
            }

            if (!endpoint) return;
            try {
                await request(endpoint, { method: 'PUT', body: { theme: preference } });
            } catch (error) {
                applyTheme(previous);
                this.preference = previous;
                errorToast(error.message);
            }
        },
    }));
}
