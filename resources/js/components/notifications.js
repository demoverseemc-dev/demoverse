/**
 * Alpine components for notifications. Registered from app.js.
 *
 *   dvBell – the top-bar bell: badge, dropdown with the latest notifications, unread-count polling.
 *
 * Notification text is rendered with x-text (textContent) only. Persistent notifications live in the
 * database; the Sakuga toast is only used, temporarily, when the unread count really increased.
 */
export default function register(Alpine) {
    Alpine.data('dvBell', ({ feedUrl, readAllUrl, readUrl, count = 0, intervalMs = 30000 } = {}) => ({
        open: false,
        count: Number(count) || 0,
        items: [],
        status: 'idle', // idle | loading | ready | error
        busy: false,
        live: '',
        timer: null,

        init() {
            this._onVisibility = () => {
                if (document.visibilityState === 'visible') {
                    this.refresh();
                    this.start();
                } else {
                    this.stop();
                }
            };
            document.addEventListener('visibilitychange', this._onVisibility);

            // Never carry an open dropdown across navigation: close when the page is being left, and when a
            // page is restored from the back/forward cache (which would otherwise show it still open).
            this._onPageHide = () => {
                this.open = false;
            };
            this._onPageShow = (event) => {
                this.open = false;
                if (event.persisted) this.refresh();
            };
            window.addEventListener('pagehide', this._onPageHide);
            window.addEventListener('pageshow', this._onPageShow);

            this.start();
        },

        destroy() {
            this.stop();
            document.removeEventListener('visibilitychange', this._onVisibility);
            window.removeEventListener('pagehide', this._onPageHide);
            window.removeEventListener('pageshow', this._onPageShow);
        },

        /** Close before following a link inside the panel, so it never lingers while the next page loads. */
        leave() {
            // Hide at once (skip the leave transition): the browser keeps painting this page until the next one renders.
            if (this.$refs.panel) this.$refs.panel.style.display = 'none';
            this.open = false;
        },

        start() {
            this.stop();
            if (!intervalMs || document.visibilityState !== 'visible') return;
            this.timer = setInterval(() => this.refresh(), intervalMs);
        },

        stop() {
            clearInterval(this.timer);
            this.timer = null;
        },

        get badge() {
            return this.count > 9 ? '9+' : String(this.count);
        },

        get buttonLabel() {
            return this.count > 0 ? `Notifications (${this.count} unread)` : 'Notifications';
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            this.open = true;
            this.load();
            this.$nextTick(() => this.$refs.panel?.focus());
        },

        close(returnFocus = true) {
            if (!this.open) return;
            this.open = false;
            if (returnFocus) this.$refs.button?.focus();
        },

        async load() {
            if (this.status !== 'ready') this.status = 'loading';
            try {
                this.apply(await window.DV.request(feedUrl, { method: 'GET' }), false);
                this.status = 'ready';
            } catch {
                if (this.status !== 'ready') this.status = 'error';
            }
        },

        /** Background poll: update the badge and toast when something new arrived. */
        async refresh() {
            if (!window.DV) return;
            try {
                this.apply(await window.DV.request(feedUrl, { method: 'GET' }), true);
                if (this.status !== 'loading') this.status = 'ready';
            } catch (error) {
                if ([401, 403, 419].includes(error?.status)) this.stop();
            }
        },

        apply(data, announce) {
            const previous = this.count;
            this.items = Array.isArray(data.items) ? data.items : [];
            this.count = Number(data.unread_count) || 0;

            if (announce && this.count > previous) {
                const latest = this.items.find((item) => !item.read);
                const title = latest?.title ?? 'You have a new notification';
                window.DV?.toast(title);
                this.live = `${title}. ${this.buttonLabel}.`;
            }
        },

        async markAllRead() {
            if (this.busy || this.count === 0) return;
            this.busy = true;
            try {
                const data = await window.DV.request(readAllUrl, { method: 'POST' });
                this.count = 0;
                this.items = this.items.map((item) => ({ ...item, read: true }));
                if (data.message) window.DV.toast(data.message);
            } catch (error) {
                window.DV.errorToast(error.message);
            } finally {
                this.busy = false;
            }
        },

        /** Mark the notification as read on the server, then follow its link. */
        async visit(item, event) {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.button === 1) return;
            event.preventDefault();
            this.leave();
            let target = item.url;
            try {
                const data = await window.DV.request(readUrl.replace('__ID__', encodeURIComponent(item.id)), { method: 'POST' });
                target = data.redirect || item.url;
            } catch {
                // Still take the user where they wanted to go; it stays unread.
            }
            window.location.assign(target);
        },
    }));
}
