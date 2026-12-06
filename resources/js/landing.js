/**
 * DEMOVERSE — public landing page only (loaded by components/layouts/landing.blade.php).
 *
 * ZZZ-inspired directional navigation between the landing sections:
 *   01 Home · 02 Explore · 03 Projects · 04 Artists · 05 Commissions
 * - Direction comes from section order: forward → current exits left, destination enters from the right;
 *   backward → the opposite. Layered diagonal panels sweep across in the same direction.
 * - URLs use #explore, #projects… so Back/Forward and deep links work (popstate re-runs the slide).
 * - Leaving the landing page for any real route plays an outgoing panel sweep, then navigates normally.
 *   Destination pages are not modified.
 * - prefers-reduced-motion (and the app's "Reduce interface motion" setting) switch instantly.
 * - Sakuga components are untouched; buttons use data-section-link / data-landing-href instead of data-href,
 *   so the global bridge never navigates them and their own effects still play on click.
 */

const root = document.documentElement;
const stage = document.querySelector('[data-landing-stage]');

if (stage) {
    initLanding();
}

function initLanding() {
    const slides = [...stage.querySelectorAll('[data-slide]')];
    const order = slides.map((slide) => slide.dataset.slide);
    const slideOf = (key) => slides.find((slide) => slide.dataset.slide === key);
    const nav = document.querySelector('[data-landing-nav]');
    const tabs = document.querySelector('[data-landing-tabs]');
    const announcer = document.querySelector('[data-landing-announcer]');
    const exitOverlay = document.querySelector('.dv-exit');

    const labels = {};
    const hrefs = {};
    document.querySelectorAll('.dv-tab[data-section-link]').forEach((tab) => {
        const key = tab.dataset.sectionLink;
        labels[key] = `${tab.querySelector('.dv-tab__num')?.textContent.trim() ?? ''} ${tab.querySelector('.dv-tab__label')?.textContent.trim() ?? key}`.trim();
        hrefs[key] = tab.href;
    });

    const reduced = () =>
        matchMedia('(prefers-reduced-motion: reduce)').matches || root.classList.contains('dv-reduce-motion');
    const isPhone = () => matchMedia('(max-width: 767px)').matches;
    const slideMs = () => (isPhone() ? 400 : 620);
    const exitMs = () => (isPhone() ? 320 : 460);

    let current = order.includes(root.dataset.section) ? root.dataset.section : order[0];
    let pending = null;
    let sequence = 0; // invalidates a deferred animation when a newer section change arrives
    let running = Promise.resolve(); // settles when the current section transition has finished
    let exiting = false;

    /* ------------------------------------------------------------ helpers */

    const urlFor = (key) => (key === order[0] ? location.pathname + location.search : `#${key}`);

    function updateNav() {
        document.querySelectorAll('[data-section-link]').forEach((el) => {
            if (el.dataset.sectionLink === current && el.tagName === 'A') el.setAttribute('aria-current', 'true');
            else el.removeAttribute('aria-current');
        });

        const active = tabs?.querySelector(`.dv-tab[data-section-link="${current}"]`);
        if (tabs && active) {
            tabs.style.setProperty('--ind-x', `${active.offsetLeft + 10}px`);
            tabs.style.setProperty('--ind-w', `${active.offsetWidth - 20}px`);
        }

        const index = order.indexOf(current);
        document.querySelectorAll('[data-section-step]').forEach((step) => {
            const target = order[index + (step.dataset.sectionStep === 'next' ? 1 : -1)];
            step.toggleAttribute('hidden', false);
            if (target) {
                step.dataset.target = target;
                step.href = hrefs[target] ?? `#${target}`;
                step.removeAttribute('aria-hidden');
                step.removeAttribute('tabindex');
                step.querySelector('[data-step-label]').textContent = labels[target] ?? target;
            } else {
                delete step.dataset.target;
                step.setAttribute('aria-hidden', 'true');
                step.setAttribute('tabindex', '-1');
            }
        });
    }

    function scrollToStage() {
        const top = stage.getBoundingClientRect().top;
        if (top >= 0) return; // already in view
        const offset = (nav?.offsetHeight ?? 0) + 8;
        window.scrollTo({ top: top + window.scrollY - offset, behavior: reduced() ? 'auto' : 'smooth' });
    }

    // A new section change while one is running finishes the previous one immediately (no overlapping transitions).
    function finishPending() {
        if (!pending) return;
        const { cleanup } = pending;
        pending = null;
        cleanup();
    }

    function announce(key, focus) {
        if (announcer) announcer.textContent = `${labels[key] ?? key} section`;
        if (focus) slideOf(key)?.querySelector('h1, h2')?.focus({ preventScroll: true });
    }

    /* ------------------------------------------------------- section slide */

    function go(target, { push = true, focus = true } = {}) {
        if (!order.includes(target)) return;
        if (target === current) {
            scrollToStage();
            return;
        }

        finishPending();
        const token = ++sequence;
        // The section actually on screen (a previous request may still be waiting for its pre-paint).
        const from = root.dataset.section;
        const direction = Math.sign(order.indexOf(target) - order.indexOf(from)) || 1;
        current = target;

        if (push) history.pushState({ landingSection: target }, '', urlFor(target));
        window.dispatchEvent(new CustomEvent('landing:navigated', { detail: { section: target, direction } }));
        updateNav();
        scrollToStage();

        if (reduced() || from === target) {
            root.dataset.section = target;
            announce(target, focus);
            return;
        }

        const incoming = slideOf(target);
        if (prepainted.has(incoming)) {
            animate(from, target, direction, focus);
        } else {
            // First visit before the idle warm-up reached it: paint it once invisibly (~100ms) instead of
            // freezing mid-animation while its artwork is rasterized.
            const capped = new Promise((resolve) => setTimeout(resolve, 250));
            Promise.race([prepaint(incoming), capped]).then(() => {
                if (token === sequence) animate(root.dataset.section, target, direction, focus);
            });
        }
    }

    function animate(from, target, direction, focus) {
        const outgoing = slideOf(from);
        const incoming = slideOf(target);

        stage.style.setProperty('--dv-dir', String(direction));
        stage.dataset.direction = direction > 0 ? 'forward' : 'backward';

        // Restart animations cleanly if the same slide is reused quickly.
        [outgoing, incoming].forEach((el) => el.classList.remove('is-leaving', 'is-entering', 'is-revealing'));
        stage.classList.remove('is-animating', 'is-resizing');

        // Lock the current height, swap sections, then ease the stage to the new height (no content jump below).
        const fromHeight = stage.offsetHeight;
        stage.style.height = `${fromHeight}px`;
        outgoing.classList.add('is-leaving');
        root.dataset.section = target;
        prepareImages(incoming);
        const toHeight = incoming.offsetHeight;
        void stage.offsetWidth;

        incoming.classList.add('is-entering');
        stage.classList.add('is-animating');
        if (Math.abs(toHeight - fromHeight) > 1) {
            stage.classList.add('is-resizing');
            stage.style.height = `${toHeight}px`;
        }
        announce(target, focus);

        // Release the outgoing section as soon as its own short exit has finished (it is invisible by then),
        // rather than when the longer entrance choreography ends.
        const releaseOutgoing = (event) => {
            if (event.target !== outgoing) return;
            outgoing.removeEventListener('animationend', releaseOutgoing);
            outgoing.classList.remove('is-leaving');
        };
        outgoing.addEventListener('animationend', releaseOutgoing);

        const cleanup = () => {
            outgoing.removeEventListener('animationend', releaseOutgoing);
            outgoing.classList.remove('is-leaving');
            incoming.classList.remove('is-entering');
            stage.classList.remove('is-animating', 'is-resizing');
            stage.style.height = '';
            delete stage.dataset.direction;
            refreshCarousels();
        };
        pending = { cleanup, timer: 0 };
        running = whenAnimationsSettle(stage, slideMs() * 2.5).then(() => {
            if (pending?.cleanup === cleanup) {
                cleanup();
                pending = null;
            }
        });
    }

    /**
     * Resolves when every finite CSS animation currently running inside `scope` has finished
     * (infinite ones such as the floating accents are ignored), or after `maxMs` as a safety net.
     */
    function whenAnimationsSettle(scope, maxMs) {
        const finite = scope
            .getAnimations({ subtree: true })
            .filter((animation) => animation.effect?.getComputedTiming().iterations !== Infinity);
        const all = Promise.allSettled(finite.map((animation) => animation.finished));
        const timeout = new Promise((resolve) => setTimeout(resolve, maxMs));
        return Promise.race([all, timeout]);
    }

    /* ----------------------------------------------------- images & stagger */

    // Images that are still loading fade in when ready instead of popping in.
    function prepareImages(scope) {
        scope.querySelectorAll('img').forEach((img) => {
            if (img.dataset.dvFade) return;
            img.dataset.dvFade = '1';
            if (img.complete && img.naturalWidth > 0) return;
            img.classList.add('dv-img-pending');
            const done = () => {
                img.classList.add('dv-img-loaded');
                img.classList.remove('dv-img-pending');
            };
            img.addEventListener('load', done, { once: true });
            img.addEventListener('error', done, { once: true });
        });
    }

    /*
     * Pre-paint: the first time a section is shown, the browser must download, decode and rasterize its
     * artwork (the SVG scenes use blur filters), which froze a frame for ~550ms mid-animation. Each hidden
     * section is therefore painted once, nearly invisibly and inert, ahead of time: at idle after load,
     * and immediately when the visitor hovers or focuses a link to it.
     */
    const prepainted = new WeakSet([slideOf(current)].filter(Boolean));
    const prepainting = new Map();

    function loadImages(slide) {
        const images = [...slide.querySelectorAll('img')];
        images.forEach((img) => {
            if (img.loading === 'lazy') img.loading = 'eager';
        });
        return Promise.all(images.map((img) => (img.decode ? img.decode().catch(() => {}) : Promise.resolve())));
    }

    function prepaint(slide, { waitForImages = false } = {}) {
        if (!slide || prepainted.has(slide)) return Promise.resolve();
        if (prepainting.has(slide)) return prepainting.get(slide);

        const run = async () => {
            if (waitForImages) await loadImages(slide);
            else loadImages(slide);
            if (prepainted.has(slide)) return;
            slide.classList.add('is-prepainting');
            slide.inert = true;
            slide.setAttribute('aria-hidden', 'true');
            await new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
            await new Promise((resolve) => setTimeout(resolve, 60));
            slide.classList.remove('is-prepainting');
            slide.inert = false;
            slide.removeAttribute('aria-hidden');
            prepainted.add(slide);
        };
        const promise = run().finally(() => prepainting.delete(slide));
        prepainting.set(slide, promise);
        return promise;
    }

    const idle = () => new Promise((resolve) => ('requestIdleCallback' in window ? requestIdleCallback(resolve, { timeout: 1500 }) : setTimeout(resolve, 200)));

    async function warmUpAll() {
        for (const slide of slides) {
            if (prepainted.has(slide)) continue;
            // Never compete with a running transition: wait for it to finish, then for an idle moment.
            await running;
            await idle();
            await running;
            await prepaint(slide, { waitForImages: true });
        }
    }

    if (!reduced()) {
        if (document.readyState === 'complete') warmUpAll();
        else window.addEventListener('load', () => warmUpAll(), { once: true });
    }

    // Intent: hovering or focusing a section link prepares that section right away.
    const prepareIntent = (event) => {
        if (reduced()) return;
        const trigger = event.target.closest?.('[data-section-link], [data-section-step]');
        const key = trigger?.dataset.sectionLink ?? trigger?.dataset.target;
        if (key && key !== root.dataset.section) prepaint(slideOf(key));
    };
    document.addEventListener('pointerover', prepareIntent, { passive: true });
    document.addEventListener('focusin', prepareIntent);

    stage.querySelectorAll('[data-stagger]').forEach((group) => {
        [...group.children].forEach((child, index) => child.style.setProperty('--i', String(index)));
    });
    prepareImages(slideOf(current));

    /* --------------------------------------------------------- carousels */

    const carousels = [...document.querySelectorAll('[data-carousel]')].map((carousel) => {
        const track = carousel.querySelector('[data-carousel-track]');
        const prev = carousel.querySelector('[data-carousel-prev]');
        const next = carousel.querySelector('[data-carousel-next]');
        const controls = carousel.querySelector('[data-carousel-controls]');
        const status = carousel.querySelector('[data-carousel-status]');
        const items = [...track.children];
        let frame = 0;
        let lastText = '';

        const step = () => {
            const first = items[0];
            if (!first) return 0;
            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            return first.getBoundingClientRect().width + gap;
        };

        const update = () => {
            const overflowing = track.scrollWidth > track.clientWidth + 2;
            controls.hidden = !overflowing;
            if (!overflowing) {
                items.forEach((item) => item.classList.add('is-in-view'));
                return;
            }
            const width = step();
            const perView = Math.max(1, Math.round(track.clientWidth / width));
            const start = Math.min(items.length - 1, Math.round(track.scrollLeft / width));
            const end = Math.min(items.length, start + perView);
            prev.disabled = track.scrollLeft <= 2;
            next.disabled = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
            items.forEach((item, index) => item.classList.toggle('is-in-view', index >= start && index < end));

            const text = perView > 1 ? `${start + 1}–${end} of ${items.length}` : `${start + 1} of ${items.length}`;
            if (text !== lastText) {
                lastText = text;
                // Coordinated text change: fade the counter out, swap, fade back in.
                status.classList.add('is-updating');
                setTimeout(() => {
                    status.textContent = text;
                    status.classList.remove('is-updating');
                }, reduced() ? 0 : 140);
            }
        };

        const schedule = () => {
            cancelAnimationFrame(frame);
            frame = requestAnimationFrame(update);
        };

        const move = (dir) => track.scrollBy({ left: dir * step(), behavior: reduced() ? 'auto' : 'smooth' });
        prev.addEventListener('click', () => move(-1));
        next.addEventListener('click', () => move(1));
        track.addEventListener('scroll', schedule, { passive: true });

        return { update: schedule };
    });

    function refreshCarousels() {
        carousels.forEach((carousel) => carousel.update());
    }

    /* ----------------------------------------------------------- hero motion */

    const home = slideOf(order[0]);
    const parallax = home?.querySelector('[data-parallax]');
    let parallaxFrame = 0;

    function updateParallax() {
        if (!parallax) return;
        const enabled = current === order[0] && !reduced() && window.innerWidth >= 768;
        parallax.style.transform = enabled ? `translate3d(0, ${(Math.min(window.scrollY, 900) * 0.12).toFixed(1)}px, 0)` : '';
    }

    // Headline reveal on first load when the page opens on Home.
    if (current === order[0] && !reduced() && home) {
        home.classList.add('is-revealing');
        whenAnimationsSettle(home, 2000).then(() => home.classList.remove('is-revealing'));
    }

    /* -------------------------------------------- outgoing route transition */

    function sectionForUrl(url) {
        return Object.keys(hrefs).find((key) => key !== order[0] && hrefs[key] === url);
    }

    function leave(url) {
        if (exiting) return;
        const targetSection = sectionForUrl(url);
        const direction = targetSection ? Math.sign(order.indexOf(targetSection) - order.indexOf(current)) || 1 : 1;

        if (reduced() || !exitOverlay) {
            window.location.assign(url);
            return;
        }

        exiting = true;
        document.body.style.setProperty('--dv-dir', String(direction));
        exitOverlay.style.setProperty('--dv-dir', String(direction));
        exitOverlay.dataset.direction = direction > 0 ? 'forward' : 'backward';
        document.body.classList.add('is-exiting');
        exitOverlay.classList.add('is-active');
        setTimeout(() => window.location.assign(url), exitMs());
    }

    // Returning with Back restores this page from the back/forward cache: undo the exit state.
    window.addEventListener('pageshow', () => {
        exiting = false;
        document.body.classList.remove('is-exiting');
        exitOverlay?.classList.remove('is-active');
    });

    const isPlainClick = (event) => event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

    function isLeavableLink(link) {
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return false;
        if (link.closest('[data-dv-action]') || link.hasAttribute('data-no-transition')) return false;
        const url = new URL(link.href, location.href);
        if (url.origin !== location.origin) return false;
        // Same page, hash only (skip link, in-page anchors) → not a navigation.
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return false;
        return true;
    }

    /* ----------------------------------------------------------- listeners */

    document.addEventListener('click', (event) => {
        if (!isPlainClick(event) || event.defaultPrevented) return;

        const sectionLink = event.target.closest?.('[data-section-link]');
        if (sectionLink && !sectionLink.hasAttribute('disabled')) {
            event.preventDefault();
            go(sectionLink.dataset.sectionLink);
            return;
        }

        const step = event.target.closest?.('[data-section-step]');
        if (step) {
            event.preventDefault();
            if (step.dataset.target) go(step.dataset.target);
            return;
        }

        const routeButton = event.target.closest?.('[data-landing-href]');
        if (routeButton && !routeButton.hasAttribute('disabled')) {
            event.preventDefault();
            leave(routeButton.dataset.landingHref);
            return;
        }

        const link = event.target.closest?.('a[href]');
        if (link && link.closest('[data-landing]') && isLeavableLink(link)) {
            event.preventDefault();
            // Small selection feedback on Explore category tiles before the page transition.
            if (link.closest('[data-slide="explore"] [data-stagger]')) link.classList.add('is-selected');
            leave(link.href);
        }
    });

    // GET forms (search) leave the page too: play the exit, then submit normally.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.closest('[data-landing]') || form.method.toLowerCase() !== 'get') return;
        if (reduced() || exiting || form.hasAttribute('data-dv-ajax')) return;
        event.preventDefault();
        const action = new URL(form.action, location.href);
        action.search = new URLSearchParams(new FormData(form)).toString();
        leave(action.toString());
    });

    // Back/Forward between sections. Other fragments (e.g. the "Skip to content" #main link) are ignored.
    window.addEventListener('popstate', (event) => {
        const key = event.state?.landingSection ?? location.hash.slice(1);
        if (key === '' || key === undefined) {
            go(order[0], { push: false, focus: false });
        } else if (order.includes(key)) {
            go(key, { push: false, focus: false });
        }
    });

    // Navbar gains its border/shadow once the page scrolls; the hero artwork drifts gently (one rAF per frame).
    const onScroll = () => {
        nav?.toggleAttribute('data-scrolled', window.scrollY > 8);
        cancelAnimationFrame(parallaxFrame);
        parallaxFrame = requestAnimationFrame(updateParallax);
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    let resizeFrame = 0;
    window.addEventListener('resize', () => {
        cancelAnimationFrame(resizeFrame);
        resizeFrame = requestAnimationFrame(() => {
            updateNav();
            updateParallax();
            refreshCarousels();
        });
    });
    window.addEventListener('landing:navigated', () => requestAnimationFrame(updateParallax));
    document.fonts?.ready.then(() => {
        updateNav();
        refreshCarousels();
    });
    refreshCarousels();

    root.dataset.section = current;
    history.replaceState({ landingSection: current }, '', urlFor(current));
    updateNav();

    window.DVLanding = { go, leave, get current() { return current; }, order };
}
