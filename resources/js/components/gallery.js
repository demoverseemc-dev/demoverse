/**
 * Fullscreen project gallery viewer (Alpine component "dvGallery").
 *
 * Open from any thumbnail; navigate with the arrow buttons, ← / → keys, or by swiping on touch screens.
 * Escape or the close button returns focus to the thumbnail that opened it. Videos load only when their
 * slide is shown (preload="none") and pause when you move away.
 */
export default function registerGallery(Alpine) {
    Alpine.data('dvGallery', (items = []) => ({
        items,
        open: false,
        index: 0,
        opener: null,
        touchX: null,
        touchY: null,
        dragX: 0,

        get current() {
            return this.items[this.index] ?? null;
        },

        get counter() {
            return `${this.index + 1} of ${this.items.length}`;
        },

        show(index, event) {
            this.opener = event?.currentTarget ?? document.activeElement;
            this.index = index;
            this.open = true;
            this.$nextTick(() => this.viewer()?.focus());
        },

        close() {
            this.pauseVideos();
            this.open = false;
            this.dragX = 0;
            this.$nextTick(() => this.opener?.focus?.());
        },

        go(delta) {
            if (this.items.length < 2) return;
            this.pauseVideos();
            this.index = (this.index + delta + this.items.length) % this.items.length;
        },

        /** The viewer is teleported to <body>, outside this component's element. */
        viewer() {
            return document.querySelector('[data-gallery-viewer]');
        },

        pauseVideos() {
            this.viewer()?.querySelectorAll('video').forEach((video) => video.pause());
        },

        keydown(event) {
            if (!this.open) return;
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.go(1);
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.go(-1);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                this.close();
            }
        },

        touchStart(event) {
            if (event.touches.length !== 1) return;
            this.touchX = event.touches[0].clientX;
            this.touchY = event.touches[0].clientY;
            this.dragX = 0;
        },

        touchMove(event) {
            if (this.touchX === null) return;
            const dx = event.touches[0].clientX - this.touchX;
            const dy = event.touches[0].clientY - this.touchY;
            // Only follow mostly-horizontal gestures, so vertical scrolling of captions still works.
            if (Math.abs(dx) > Math.abs(dy)) this.dragX = dx;
        },

        touchEnd() {
            if (this.touchX === null) return;
            const threshold = Math.min(80, window.innerWidth * 0.18);
            if (this.dragX <= -threshold) this.go(1);
            else if (this.dragX >= threshold) this.go(-1);
            this.touchX = null;
            this.dragX = 0;
        },
    }));
}
