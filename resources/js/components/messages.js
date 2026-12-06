/**
 * Alpine components for messaging (direct + group). Registered from app.js.
 *
 *   dvChat               – one open conversation: renders confirmed messages, polls for new messages,
 *                          reactions and group changes, reaction menu and the image viewer.
 *   dvComposer           – text + image composer (preview, remove, real upload progress, emoji insert).
 *   dvEmojiPicker        – compact searchable emoji picker with recently used emoji.
 *   dvConversationList   – the inbox list: filters, search, live previews/unread counts.
 *   dvPeoplePicker       – person search used by "New message", "Create group" and "Add members".
 *   dvGroupPanel         – group info side panel: details, members, roles, add/remove, leave.
 *
 * User content (message text, names, file names) is only ever written with textContent or x-text,
 * never innerHTML. A message is only rendered after the server confirmed it (2xx) — delivery is never
 * faked, and the Sakuga send button only plays done() after that confirmation.
 */
import { EMOJI_CATEGORIES, ALL_EMOJIS } from './emoji-data';
import { downscale } from '../uploader';

const plural = (n, one, many) => `${n} ${n === 1 ? one : many}`;
const reduceMotion = () =>
    matchMedia('(prefers-reduced-motion: reduce)').matches || document.documentElement.classList.contains('dv-reduce-motion');
const coarsePointer = () => matchMedia('(pointer: coarse)').matches;
const ACCEPTED_IMAGES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const RECENT_KEY = 'dv.emoji.recent';

/** Fill an avatar slot (cloned from the avatar template) with an <img> or initials. */
function fillAvatar(slot, person) {
    if (!slot) return;
    const img = slot.querySelector('img');
    const initials = slot.querySelector('[data-initials]');
    const label = slot.querySelector('[data-name]');
    if (label) label.textContent = person?.name ?? 'Someone';

    if (person?.avatar) {
        img.src = person.avatar;
        img.alt = person.name ?? '';
        img.hidden = false;
        initials.hidden = true;
    } else {
        img.removeAttribute('src');
        img.hidden = true;
        initials.hidden = false;
        initials.textContent = person?.initials ?? '?';
    }
}

/** Aspect ratio for a single image, clamped so very tall/wide images stay reasonable. */
function aspectOf(attachment) {
    const w = Number(attachment.width) || 4;
    const h = Number(attachment.height) || 3;
    return Math.min(1.9, Math.max(0.6, w / h)).toFixed(3);
}

export default function register(Alpine) {
    Alpine.store('dvGroup', { name: '', count: 0, avatar: null, initials: '', myRole: null });

    /* ================================================================ chat */

    Alpine.data('dvChat', ({ pollUrl, lastId = 0, intervalMs = 4000, conversationId = null, anchorId = null, isGroup = false, membersVersion = null, serverTime = null, inboxEvery = 3 } = {}) => ({
        showNewPill: false,
        removed: false,
        lastId: Number(lastId) || 0,
        seen: new Set(),
        timer: null,
        polling: false,
        stopped: false,
        ticks: 0,
        since: serverTime,
        membersVersion,
        reactionMenu: { open: false, messageId: null, top: 0, left: 0 },
        viewer: { items: [], index: 0, sender: '', time: '' },

        init() {
            this.$refs.list.querySelectorAll('[data-message-id]').forEach((el) => this.seen.add(Number(el.dataset.messageId)));

            this.$nextTick(() => {
                const anchor = anchorId ? document.getElementById(`m-${anchorId}`) : null;
                if (anchor) this.$refs.scroller.scrollTop = Math.max(0, anchor.offsetTop - 96);
                else this.scrollToBottom(false);
            });

            this._onVisibility = () => {
                if (document.visibilityState === 'visible') {
                    this.poll();
                    this.start();
                } else {
                    this.stop();
                }
            };
            this._onSent = (event) => this.onSent(event);
            document.addEventListener('visibilitychange', this._onVisibility);
            window.addEventListener('dv:message-sent', this._onSent);
            this.start();
        },

        destroy() {
            this.stopped = true;
            this.stop();
            document.removeEventListener('visibilitychange', this._onVisibility);
            window.removeEventListener('dv:message-sent', this._onSent);
        },

        start() {
            this.stop();
            if (this.stopped || !intervalMs || document.visibilityState !== 'visible') return;
            this.timer = setInterval(() => this.poll(), intervalMs);
        },

        stop() {
            clearInterval(this.timer);
            this.timer = null;
        },

        firstRenderedId() {
            const first = this.$refs.list.querySelector('[data-message-id]');
            return first ? Number(first.dataset.messageId) : 0;
        },

        async poll() {
            if (this.polling || this.stopped || !window.DV) return;
            this.polling = true;
            this.ticks++;

            try {
                const requestedAt = performance.now();
                const url = new URL(pollUrl, window.location.origin);
                url.searchParams.set('after', String(this.lastId));
                url.searchParams.set('from', String(this.firstRenderedId()));
                if (isGroup && this.membersVersion) url.searchParams.set('members', this.membersVersion);
                if (this.since && this.ticks % inboxEvery === 0) url.searchParams.set('since', this.since);

                const data = await window.DV.request(url.toString(), { method: 'GET' });
                const items = Array.isArray(data.items) ? data.items : [];
                const nearBottom = this.isNearBottom();
                const added = this.append(items);

                // Polling advances the cursor only from what the server returned, so nothing is skipped.
                for (const item of items) this.lastId = Math.max(this.lastId, Number(item.id) || 0);

                if (added.length) {
                    if (nearBottom || added.every((item) => item.mine)) this.scrollToBottom();
                    else this.showNewPill = true;
                }

                this.syncReactions(data.reactions ?? {});

                if (data.group) {
                    if (data.group.members) this.membersVersion = data.group.members_version;
                    window.dispatchEvent(new CustomEvent('dv:group', { detail: { group: data.group, requestedAt } }));
                }

                if (data.inbox) {
                    this.since = data.inbox.server_time ?? this.since;
                    window.dispatchEvent(new CustomEvent('dv:inbox', { detail: data.inbox }));
                }

                if (typeof data.unread_total === 'number') {
                    window.dispatchEvent(new CustomEvent('dv:messages-unread', { detail: { count: data.unread_total } }));
                }
            } catch (error) {
                // Lost access (removed from the group / left in another tab) or session: stop and say so.
                if ([403, 404].includes(error?.status)) {
                    this.removed = true;
                    this.stopped = true;
                    this.stop();
                } else if ([401, 419].includes(error?.status)) {
                    this.stopped = true;
                    this.stop();
                }
            } finally {
                this.polling = false;
            }
        },

        /** dv:message-sent from the composer (dispatched only after a 2xx response). */
        onSent(event) {
            const item = event.detail?.item;
            if (!item) return;
            this.append([item]);
            this.lastId = Math.max(this.lastId, Number(item.id) || 0);
            this.scrollToBottom();
        },

        /** Render items that are not on the page yet; returns the ones that were added. */
        append(items) {
            const added = [];

            for (const item of items) {
                const id = Number(item?.id);
                if (!id || this.seen.has(id)) continue;
                this.seen.add(id);
                this.render(item);
                added.push(item);
            }

            if (added.length) {
                this.$refs.empty?.remove();
                const last = added[added.length - 1];
                const text = String(last.body ?? '').trim() || (last.attachments?.length ? '📷 Photo' : '');
                window.dispatchEvent(
                    new CustomEvent('dv:chat-activity', {
                        detail: {
                            conversationId,
                            body: text,
                            mine: !!last.mine,
                            system: last.kind === 'system',
                            sender: isGroup && !last.mine ? String(last.sender?.name ?? '').split(' ')[0] : '',
                        },
                    }),
                );
            }

            return added;
        },

        render(item) {
            const list = this.$refs.list;
            const id = Number(item.id);
            const messages = [...list.querySelectorAll('[data-message-id]')];
            const next = messages.find((el) => Number(el.dataset.messageId) > id) ?? null;
            const previous = next ? (messages[messages.indexOf(next) - 1] ?? null) : (messages[messages.length - 1] ?? null);

            if (!next && (!previous || previous.dataset.day !== item.day_key)) {
                const day = this.$refs.tplDay.content.firstElementChild.cloneNode(true);
                day.dataset.daySeparator = item.day_key ?? '';
                day.setAttribute('aria-label', item.day_label ?? '');
                day.querySelector('[data-label]').textContent = item.day_label ?? '';
                list.append(day);
            }

            const el = item.kind === 'system' ? this.buildSystem(item) : this.buildBubble(item);
            list.insertBefore(el, next);
            this.applyGrouping(el);
            if (next) this.applyGrouping(next);
        },

        buildSystem(item) {
            const el = this.$refs.tplSystem.content.firstElementChild.cloneNode(true);
            el.id = `m-${item.id}`;
            el.dataset.messageId = String(item.id);
            el.dataset.day = item.day_key ?? '';
            el.querySelector('[data-body]').textContent = String(item.body ?? '');
            const time = el.querySelector('[data-time]');
            time.dateTime = item.time_iso ?? '';
            time.textContent = item.time_human ?? '';
            return el;
        },

        buildBubble(item) {
            const mine = !!item.mine;
            const el = (mine ? this.$refs.tplMine : this.$refs.tplTheirs).content.firstElementChild.cloneNode(true);
            el.id = `m-${item.id}`;
            el.dataset.messageId = String(item.id);
            el.dataset.day = item.day_key ?? '';
            el.dataset.sender = String(item.sender?.id ?? '');
            if (item.reactions_url) el.dataset.reactionsUrl = item.reactions_url;

            if (!mine) {
                fillAvatar(el.querySelector('[data-avatar]'), item.sender);
                const name = el.querySelector('[data-sender-name]');
                if (name) name.textContent = item.sender?.name ?? '';
            }
            const sr = el.querySelector('[data-sr-label]');
            if (sr) sr.textContent = `${mine ? 'You' : (item.sender?.name ?? 'They')} said:`;

            const body = el.querySelector('[data-body]');
            const text = String(item.body ?? '');
            body.textContent = text;
            body.hidden = text === '';

            this.renderAttachments(el, item);
            this.renderReactions(el, item.reactions ?? []);

            const time = el.querySelector('[data-time]');
            time.dateTime = item.time_iso ?? '';
            time.textContent = item.time_human ?? '';
            return el;
        },

        renderAttachments(el, item) {
            const box = el.querySelector('[data-attachments]');
            const attachments = Array.isArray(item.attachments) ? item.attachments : [];
            box.hidden = attachments.length === 0;
            box.dataset.count = String(attachments.length);
            const who = item.mine ? 'you' : (item.sender?.name ?? 'them');

            attachments.forEach((attachment, index) => {
                const button = this.$refs.tplAttachment.content.firstElementChild.cloneNode(true);
                const img = button.querySelector('img');
                img.src = attachment.url;
                img.alt = `Image ${index + 1} of ${attachments.length} sent by ${who}`;
                if (attachment.width && attachment.height) {
                    img.width = attachment.width;
                    img.height = attachment.height;
                }
                button.dataset.full = attachment.url;
                button.dataset.download = attachment.download_url;
                button.dataset.name = attachment.name ?? 'image';
                button.setAttribute('aria-label', `Open image ${index + 1} of ${attachments.length}`);
                if (attachments.length === 1) button.style.setProperty('--dv-ar', aspectOf(attachment));
                box.append(button);
            });
        },

        /** Same rule as the server: consecutive messages by one sender on one day are grouped. */
        applyGrouping(el) {
            if (!el?.dataset?.messageId || el.dataset.kind === 'system') return;
            let previous = el.previousElementSibling;
            while (previous && !previous.dataset.messageId && !previous.dataset.daySeparator) previous = previous.previousElementSibling;

            const continued = !!previous
                && !!previous.dataset.messageId
                && previous.dataset.kind !== 'system'
                && previous.dataset.sender === el.dataset.sender
                && previous.dataset.day === el.dataset.day;

            el.classList.toggle('mt-1', continued);
            el.classList.toggle('mt-4', !continued);
            el.querySelector('[data-avatar]')?.classList.toggle('invisible', continued);
            const name = el.querySelector('[data-sender-name]');
            if (name) name.hidden = continued;
        },

        /* ------------------------------------------------------------ reactions */

        renderReactions(el, reactions) {
            const box = el.querySelector('[data-reactions]');
            if (!box) return;
            const key = JSON.stringify(reactions);
            if (box.dataset.key === key) return;
            box.dataset.key = key;
            box.replaceChildren();

            for (const reaction of reactions) {
                const chip = this.$refs.tplReaction.content.firstElementChild.cloneNode(true);
                chip.dataset.emoji = reaction.emoji;
                chip.setAttribute('aria-pressed', reaction.mine ? 'true' : 'false');
                chip.querySelector('[data-emoji]').textContent = reaction.emoji;
                chip.querySelector('[data-count]').textContent = String(reaction.count);
                const names = (reaction.names ?? []).join(', ');
                const label = `${names || plural(reaction.count, 'person', 'people')} reacted with ${reaction.emoji}`;
                chip.title = label;
                chip.querySelector('[data-label]').textContent = `${label}. ${reaction.mine ? 'Remove your reaction' : 'Add this reaction'}.`;
                box.append(chip);
            }
        },

        syncReactions(map) {
            const from = this.firstRenderedId();
            this.$refs.list.querySelectorAll('[data-message-id][data-reactions-url]').forEach((el) => {
                const id = Number(el.dataset.messageId);
                if (id >= from) this.renderReactions(el, map[id] ?? []);
            });
        },

        async toggleReaction(messageEl, emoji) {
            const url = messageEl?.dataset.reactionsUrl;
            if (!url || this.removed) return;

            try {
                const data = await window.DV.request(url, { method: 'POST', body: { emoji } });
                this.renderReactions(messageEl, data.reactions ?? []);
            } catch (error) {
                window.DV.errorToast(error.message);
                if ([403, 404].includes(error?.status)) this.removed = true;
            }
        },

        openReactionMenu(button) {
            const message = button.closest('[data-message-id]');
            if (!message) return;
            const rect = button.getBoundingClientRect();
            const width = 7 * 42 + 16;
            this.reactionMenu = {
                open: true,
                messageId: message.dataset.messageId,
                top: Math.max(8, rect.top - 56),
                left: Math.min(window.innerWidth - width - 8, Math.max(8, rect.left + rect.width / 2 - width / 2)),
            };
            this._reactionReturn = button;
            this.$nextTick(() => this.$refs.reactionMenu?.querySelector('button')?.focus());
        },

        closeReactionMenu(returnFocus = true) {
            if (!this.reactionMenu.open) return;
            this.reactionMenu.open = false;
            if (returnFocus) this._reactionReturn?.focus?.();
        },

        pickReaction(emoji) {
            const el = document.getElementById(`m-${this.reactionMenu.messageId}`);
            this.closeReactionMenu();
            this.toggleReaction(el, emoji);
        },

        reactionMenuKeys(event) {
            const buttons = [...this.$refs.reactionMenu.querySelectorAll('button')];
            const index = buttons.indexOf(document.activeElement);
            if (event.key === 'ArrowRight') buttons[(index + 1) % buttons.length]?.focus();
            else if (event.key === 'ArrowLeft') buttons[(index - 1 + buttons.length) % buttons.length]?.focus();
            else return;
            event.preventDefault();
        },

        /** Delegated clicks inside the message list. */
        onListClick(event) {
            const trigger = event.target.closest('[data-react-open]');
            if (trigger) {
                event.preventDefault();
                this.openReactionMenu(trigger);
                return;
            }

            const chip = event.target.closest('[data-reaction-chip]');
            if (chip) {
                this.toggleReaction(chip.closest('[data-message-id]'), chip.dataset.emoji);
                return;
            }

            const image = event.target.closest('[data-attachment]');
            if (image) this.openViewer(image);
        },

        /* -------------------------------------------------------------- viewer */

        openViewer(button) {
            const message = button.closest('[data-message-id]');
            const buttons = [...message.querySelectorAll('[data-attachment]')];
            this.viewer = {
                items: buttons.map((b, i) => ({ url: b.dataset.full, download: b.dataset.download, name: b.dataset.name, alt: b.querySelector('img')?.alt ?? `Image ${i + 1}` })),
                index: Math.max(0, buttons.indexOf(button)),
                sender: message.querySelector('[data-sr-label]')?.textContent?.replace(/ said:$/, '') ?? '',
                time: message.querySelector('[data-time]')?.textContent ?? '',
            };
            this._viewerReturn = button;
            this.$refs.viewer.showModal();
        },

        closeViewer() {
            if (this.$refs.viewer.open) this.$refs.viewer.close();
        },

        onViewerClosed() {
            this._viewerReturn?.focus?.();
        },

        step(delta) {
            const count = this.viewer.items.length;
            if (count < 2) return;
            this.viewer.index = (this.viewer.index + delta + count) % count;
        },

        get current() {
            return this.viewer.items[this.viewer.index] ?? null;
        },

        /* -------------------------------------------------------------- scroll */

        isNearBottom() {
            const el = this.$refs.scroller;
            return el.scrollHeight - el.scrollTop - el.clientHeight < 140;
        },

        onScroll() {
            if (this.showNewPill && this.isNearBottom()) this.showNewPill = false;
            if (this.reactionMenu.open) this.closeReactionMenu(false);
        },

        scrollToBottom(smooth = true) {
            const el = this.$refs.scroller;
            el.scrollTo({ top: el.scrollHeight, behavior: smooth && !reduceMotion() ? 'smooth' : 'auto' });
            this.showNewPill = false;
        },
    }));

    /* ============================================================ composer */

    Alpine.data('dvComposer', ({ action, maxImages = 4, maxKb = 8192, maxEdge = 2400 } = {}) => ({
        files: [],
        busy: false,
        measurable: false,
        progressVisible: false,
        error: '',
        dragging: false,
        xhr: null,
        progressTimer: null,
        progressCleanup: null,

        destroy() {
            this.xhr?.abort();
            this.files.forEach((f) => URL.revokeObjectURL(f.url));
        },

        get canSend() {
            return !this.busy;
        },

        openPicker() {
            this.$refs.file.click();
        },

        async pick(event) {
            const list = [...(event.target.files ?? [])];
            event.target.value = '';
            await this.addFiles(list);
        },

        async drop(event) {
            this.dragging = false;
            await this.addFiles([...(event.dataTransfer?.files ?? [])]);
        },

        async paste(event) {
            const images = [...(event.clipboardData?.files ?? [])].filter((file) => ACCEPTED_IMAGES.includes(file.type));
            if (!images.length) return;
            event.preventDefault();
            await this.addFiles(images);
        },

        async addFiles(list) {
            this.error = '';

            for (const original of list) {
                if (this.files.length >= maxImages) {
                    this.fail(`You can send up to ${maxImages} images at once.`);
                    break;
                }
                if (!ACCEPTED_IMAGES.includes(original.type)) {
                    this.fail('Please choose JPG, PNG, WebP or GIF images.');
                    continue;
                }

                const file = await downscale(original, maxEdge);
                if (file.size > maxKb * 1024) {
                    this.fail(`“${original.name}” is larger than ${Math.round(maxKb / 1024)} MB even after optimizing.`);
                    continue;
                }

                this.files.push({ file, url: URL.createObjectURL(file), name: original.name });
            }
        },

        /** Lets the Sakuga bar finish its run to 100% (sakuga:done) before hiding it; never waits more than 4s. */
        completeProgress(progress) {
            this.cancelProgressHide();
            const hide = () => {
                this.cancelProgressHide();
                this.progressVisible = false;
            };
            const onDone = () => {
                clearTimeout(this.progressTimer);
                this.progressTimer = setTimeout(hide, 500);
            };
            progress?.addEventListener('sakuga:done', onDone, { once: true });
            this.progressCleanup = () => progress?.removeEventListener('sakuga:done', onDone);
            this.progressTimer = setTimeout(hide, 4000);
            progress?.set?.(1);
        },

        cancelProgressHide() {
            clearTimeout(this.progressTimer);
            this.progressCleanup?.();
            this.progressCleanup = null;
        },

        remove(index) {
            const [removed] = this.files.splice(index, 1);
            if (removed) URL.revokeObjectURL(removed.url);
            this.$nextTick(() => this.$refs.input?.focus());
        },

        fail(message) {
            this.error = message;
            window.DV?.errorToast(message);
        },

        autosize() {
            const input = this.$refs.input;
            if (!input) return;
            input.style.height = 'auto';
            input.style.height = `${Math.min(input.scrollHeight, 168)}px`;
        },

        onKeydown(event) {
            if (event.key !== 'Enter' || event.shiftKey || event.isComposing || coarsePointer()) return;
            event.preventDefault();
            this.send();
        },

        insertEmoji(emoji) {
            const input = this.$refs.input;
            const start = input.selectionStart ?? input.value.length;
            const end = input.selectionEnd ?? input.value.length;
            input.setRangeText(emoji, start, end, 'end');
            input.dispatchEvent(new Event('input', { bubbles: true }));
            if (!coarsePointer()) input.focus();
        },

        clearErrors() {
            this.error = '';
            this.$refs.input?.removeAttribute('aria-invalid');
        },

        send() {
            if (this.busy) return;
            this.clearErrors();

            const text = this.$refs.input.value;
            if (!text.trim() && !this.files.length) {
                this.error = 'Write a message or attach an image before sending.';
                this.$refs.input.setAttribute('aria-invalid', 'true');
                this.$refs.input.focus();
                return;
            }

            const data = new FormData();
            data.append('body', text);
            this.files.forEach((entry) => data.append('images[]', entry.file, entry.file.name));

            const hasFiles = this.files.length > 0;
            const progress = this.$refs.progress;
            this.busy = true;
            this.measurable = false;
            this.cancelProgressHide();
            this.progressVisible = hasFiles;
            progress?.reset?.();
            this.$refs.send?.setAttribute('disabled', '');

            const xhr = (this.xhr = new XMLHttpRequest());
            xhr.open('POST', action);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]')?.content ?? '');

            if (hasFiles) {
                xhr.upload.addEventListener('progress', (event) => {
                    if (!event.lengthComputable) return;
                    this.measurable = true;
                    progress?.set?.(Math.min(0.99, event.loaded / event.total));
                });
            }

            const finish = () => {
                this.busy = false;
                this.xhr = null;
                this.$refs.send?.removeAttribute('disabled');
            };

            xhr.addEventListener('load', () => {
                let body = null;
                try {
                    body = JSON.parse(xhr.responseText);
                } catch {
                    body = null;
                }

                if (xhr.status >= 200 && xhr.status < 300 && body?.item) {
                    // The server stored the message: only now play the Sakuga confirmation.
                    const send = this.$refs.send;
                    if (send?.tagName === 'SAKUGA-BUTTON' && typeof send.done === 'function') send.done();
                    if (hasFiles && this.measurable) this.completeProgress(progress);
                    window.dispatchEvent(new CustomEvent('dv:message-sent', { detail: { item: body.item } }));

                    this.$refs.input.value = '';
                    this.autosize();
                    this.files.forEach((f) => URL.revokeObjectURL(f.url));
                    this.files = [];
                    if (!hasFiles || !this.measurable) this.progressVisible = false;
                    finish();
                    if (!coarsePointer()) this.$nextTick(() => this.$refs.input?.focus());
                    return;
                }

                this.progressVisible = false;
                finish();
                this.handleFailure(xhr.status, body);
            });

            xhr.addEventListener('error', () => {
                this.progressVisible = false;
                finish();
                this.fail('Network error — your message was not sent. Check your connection and try again.');
            });

            xhr.addEventListener('abort', () => {
                this.progressVisible = false;
                finish();
            });

            xhr.send(data);
        },

        handleFailure(status, body) {
            if (status === 422 && body?.errors) {
                const errors = body.errors;
                const first = Object.values(errors)[0];
                const message = Array.isArray(first) ? first[0] : String(first ?? 'Please check your message.');
                if (errors.body) this.$refs.input.setAttribute('aria-invalid', 'true');
                this.fail(message);
                return;
            }

            const messages = {
                401: 'Please sign in again to send messages.',
                403: body?.message && body.message !== 'This action is unauthorized.' ? body.message : "You can't send messages in this conversation.",
                404: "You're no longer part of this conversation.",
                413: 'Those images are too large to send. Try fewer or smaller images.',
                419: 'Your session expired. Refresh the page and try again.',
                429: 'You’re sending messages too quickly. Wait a moment and try again.',
            };
            this.fail(messages[status] ?? body?.message ?? 'Your message could not be sent. Please try again.');
            if (status === 404) window.dispatchEvent(new CustomEvent('dv-chat-removed'));
        },
    }));

    /* ========================================================= emoji picker */

    Alpine.data('dvEmojiPicker', () => ({
        open: false,
        q: '',
        category: 'smileys',
        recent: [],
        categories: EMOJI_CATEGORIES,

        init() {
            try {
                this.recent = JSON.parse(localStorage.getItem(RECENT_KEY) ?? '[]').filter((e) => typeof e === 'string').slice(0, 16);
            } catch {
                this.recent = [];
            }
            if (this.recent.length) this.category = 'recent';
        },

        get tabs() {
            const tabs = this.categories.map((c) => ({ id: c.id, label: c.label, icon: c.icon }));
            return this.recent.length ? [{ id: 'recent', label: 'Recently used', icon: '🕘' }, ...tabs] : tabs;
        },

        get visible() {
            const q = this.q.trim().toLowerCase();
            if (q) {
                // Best matches first: the emoji's main name, then any whole keyword, then partial matches.
                const rank = ([, keywords]) => {
                    const words = keywords.split(' ');
                    if (words[0] === q) return 0;
                    if (words.includes(q)) return 1;
                    if (words.some((word) => word.startsWith(q))) return 2;
                    return 3;
                };
                return ALL_EMOJIS.filter(([, keywords]) => keywords.includes(q))
                    .map((entry, index) => ({ entry, index, rank: rank(entry) }))
                    .sort((x, y) => x.rank - y.rank || x.index - y.index)
                    .map(({ entry }) => entry)
                    .slice(0, 64);
            }
            if (this.category === 'recent') return this.recent.map((emoji) => [emoji, ALL_EMOJIS.find(([e]) => e === emoji)?.[1] ?? 'recent']);
            return this.categories.find((c) => c.id === this.category)?.items ?? [];
        },

        get heading() {
            if (this.q.trim()) return this.visible.length ? 'Search results' : 'No emoji found';
            return this.tabs.find((t) => t.id === this.category)?.label ?? '';
        },

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            this.open = true;
            this.$nextTick(() => {
                if (!coarsePointer()) this.$refs.search?.focus();
                else this.$refs.grid?.querySelector('button')?.focus();
            });
        },

        close(returnFocus = true) {
            if (!this.open) return;
            this.open = false;
            this.q = '';
            if (returnFocus) this.$refs.toggle?.focus();
        },

        choose(emoji) {
            this.recent = [emoji, ...this.recent.filter((e) => e !== emoji)].slice(0, 16);
            try {
                localStorage.setItem(RECENT_KEY, JSON.stringify(this.recent));
            } catch {
                /* storage unavailable: recent emoji are just not remembered */
            }
            this.$dispatch('dv-emoji', { emoji });
        },

        nameOf(keywords) {
            return keywords.split(' ').slice(0, 2).join(' ');
        },

        /** Arrow-key navigation over the emoji grid (8 columns). */
        gridKeys(event) {
            const buttons = [...this.$refs.grid.querySelectorAll('button')];
            const index = buttons.indexOf(document.activeElement);
            if (index < 0) return;
            const columns = 8;
            const moves = { ArrowRight: 1, ArrowLeft: -1, ArrowDown: columns, ArrowUp: -columns, Home: -index, End: buttons.length - 1 - index };
            if (!(event.key in moves)) return;
            event.preventDefault();
            const target = index + moves[event.key];
            if (target < 0 && event.key === 'ArrowUp') {
                this.$refs.search?.focus();
                return;
            }
            buttons[Math.max(0, Math.min(buttons.length - 1, target))]?.focus();
        },

        searchKeys(event) {
            if (event.key === 'ArrowDown' || event.key === 'Enter') {
                const first = this.$refs.grid.querySelector('button');
                if (!first) return;
                event.preventDefault();
                if (event.key === 'Enter') first.click();
                else first.focus();
            }
        },
    }));

    /* ======================================================= avatar input */

    /** Optional group photo: preview + in-browser downscale (the file input itself is submitted with the form). */
    Alpine.data('dvAvatarInput', ({ maxEdge = 512 } = {}) => ({
        preview: null,

        async pick(event) {
            const input = event.target;
            const original = input.files?.[0];
            if (!original) return this.clear();
            if (!ACCEPTED_IMAGES.includes(original.type)) {
                this.clear();
                window.DV?.errorToast('Please choose a JPG, PNG, WebP or GIF image.');
                return;
            }
            const file = await downscale(original, maxEdge);
            if (file !== original && typeof DataTransfer === 'function') {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            }
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = URL.createObjectURL(file);
        },

        clear() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = null;
            if (this.$refs.avatarFile) this.$refs.avatarFile.value = '';
        },
    }));

    /* ====================================================== people picker */

    Alpine.data('dvPeoplePicker', ({ url, conversationId = null, multiple = true, limit = 31 } = {}) => ({
        q: '',
        results: [],
        selected: [],
        loading: false,
        searched: false,
        active: -1,
        timer: null,
        requestId: 0,

        search() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.run(), 180);
        },

        async run() {
            const q = this.q.trim();
            this.active = -1;
            if (!q) {
                this.results = [];
                this.searched = false;
                return;
            }

            const requestId = ++this.requestId;
            this.loading = true;
            try {
                const target = new URL(url, window.location.origin);
                target.searchParams.set('q', q);
                if (conversationId) target.searchParams.set('conversation', String(conversationId));
                const data = await window.DV.request(target.toString(), { method: 'GET' });
                if (requestId !== this.requestId) return;
                this.results = Array.isArray(data.items) ? data.items : [];
                this.searched = true;
            } catch (error) {
                if (requestId === this.requestId) window.DV.errorToast(error.message);
            } finally {
                if (requestId === this.requestId) this.loading = false;
            }
        },

        isSelected(person) {
            return this.selected.some((p) => p.id === person.id);
        },

        async choose(person) {
            if (!multiple) {
                try {
                    const data = await window.DV.request(person.start_url, { method: 'POST' });
                    if (data.redirect) window.location.assign(data.redirect);
                } catch (error) {
                    window.DV.errorToast(error.message);
                }
                return;
            }

            if (this.isSelected(person)) {
                this.unselect(person);
                return;
            }
            if (this.selected.length >= limit) {
                window.DV.errorToast(`You can add up to ${limit} people.`);
                return;
            }
            this.selected.push(person);
            this.$refs.query?.focus();
        },

        unselect(person) {
            this.selected = this.selected.filter((p) => p.id !== person.id);
        },

        reset() {
            this.q = '';
            this.results = [];
            this.selected = [];
            this.searched = false;
            this.active = -1;
        },

        keys(event) {
            if (!this.results.length) return;
            if (event.key === 'ArrowDown') this.active = (this.active + 1) % this.results.length;
            else if (event.key === 'ArrowUp') this.active = (this.active - 1 + this.results.length) % this.results.length;
            else if (event.key === 'Enter') this.choose(this.results[Math.max(0, this.active)]);
            else return;
            event.preventDefault();
        },
    }));

    /* ========================================================= group panel */

    Alpine.data('dvGroupPanel', ({ group = {}, addUrl, leaveUrl, maxMembers = 32, avatarMaxEdge = 512 } = {}) => ({
        open: false,
        editing: false,
        adding: false,
        group: { name: '', description: '', avatar: null, initials: '', my_role: null, members: [], ...group },
        avatarPreview: null,
        removeAvatar: false,
        localChangeAt: 0,

        init() {
            this.publish();
            this._onGroup = (event) => this.applyPolled(event.detail ?? {});
            window.addEventListener('dv:group', this._onGroup);
        },

        destroy() {
            window.removeEventListener('dv:group', this._onGroup);
        },

        get canManage() {
            return ['owner', 'admin'].includes(this.group.my_role);
        },

        get isOwner() {
            return this.group.my_role === 'owner';
        },

        get memberCount() {
            return this.group.members.length;
        },

        get roleLabel() {
            return { owner: 'You own this group', admin: 'You’re an admin' }[this.group.my_role] ?? '';
        },

        apply(next) {
            const members = Array.isArray(next.members) ? next.members : this.group.members;
            this.group = { ...this.group, ...next, members };
            this.publish();
        },

        /** Applies the server's answer to a change made in this panel; older poll results are ignored from now on. */
        applyLocal(next) {
            this.localChangeAt = performance.now();
            this.apply(next ?? {});
        },

        /**
         * A poll that was already in flight when this panel changed the group can answer with the previous state
         * (old roles, member order). Applying it would briefly undo the change and shift rows under the pointer.
         */
        applyPolled({ group, requestedAt = 0 }) {
            if (!group || requestedAt < this.localChangeAt) return;
            this.apply(group);
        },

        publish() {
            const store = Alpine.store('dvGroup');
            store.name = this.group.name;
            store.count = this.group.members.length;
            store.avatar = this.group.avatar;
            store.initials = this.group.initials;
            store.myRole = this.group.my_role;
        },

        show() {
            this.open = true;
        },

        close() {
            this.open = false;
            this.editing = false;
            this.adding = false;
            this.$nextTick(() => document.querySelector('[data-group-info-toggle]')?.focus());
        },

        startEditing() {
            this.editing = true;
            this.adding = false;
            this.avatarPreview = null;
            this.removeAvatar = false;
            this.$nextTick(() => this.$refs.editName?.focus());
        },

        async pickAvatar(event) {
            const input = event.target;
            const original = input.files?.[0];
            if (!original) return;
            if (!ACCEPTED_IMAGES.includes(original.type)) {
                input.value = '';
                window.DV.errorToast('Please choose a JPG, PNG, WebP or GIF image.');
                return;
            }
            const file = await downscale(original, avatarMaxEdge);
            if (file !== original && typeof DataTransfer === 'function') {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
            }
            if (this.avatarPreview) URL.revokeObjectURL(this.avatarPreview);
            this.avatarPreview = URL.createObjectURL(file);
            this.removeAvatar = false;
        },

        saved(event) {
            if (event.detail?.group) this.applyLocal(event.detail.group);
            this.editing = false;
            this.avatarPreview = null;
        },

        async addSelected(picker) {
            if (!picker.selected.length) return;
            try {
                const data = await window.DV.request(addUrl, { method: 'POST', body: { member_ids: picker.selected.map((p) => p.id) } });
                this.applyLocal(data.group);
                picker.reset();
                this.adding = false;
                window.DV.toast(data.message);
            } catch (error) {
                const message = error.data?.errors?.member_ids?.[0] ?? error.message;
                window.DV.errorToast(message);
            }
        },

        async removeMember(member) {
            if (!member.remove_url) return;
            const ok = await window.DV.confirm({
                title: `Remove ${member.name} from the group?`,
                body: 'They will lose access to this group and its messages and images right away.',
                confirmLabel: 'Remove',
            });
            if (!ok) return;
            try {
                const data = await window.DV.request(member.remove_url, { method: 'DELETE' });
                this.applyLocal(data.group);
                window.DV.toast(data.message);
            } catch (error) {
                window.DV.errorToast(error.message);
            }
        },

        async setRole(member, role) {
            if (!member.role_url) return;
            try {
                const data = await window.DV.request(member.role_url, { method: 'PATCH', body: { role } });
                this.applyLocal(data.group);
                window.DV.toast(data.message);
            } catch (error) {
                window.DV.errorToast(error.message);
            }
        },

        async leave() {
            const others = this.group.members.filter((m) => !m.is_me);
            const body = this.isOwner && others.length
                ? 'You own this group. Ownership passes to the longest-standing admin, or member if there are no admins. You will lose access to its messages.'
                : 'You will lose access to this group and its messages. Someone will need to add you again to rejoin.';
            const ok = await window.DV.confirm({ title: `Leave ${this.group.name}?`, body, confirmLabel: 'Leave group' });
            if (!ok) return;
            try {
                const data = await window.DV.request(leaveUrl, { method: 'POST' });
                window.DV.toast(data.message);
                window.DV.navigate(data.redirect, 700);
            } catch (error) {
                window.DV.errorToast(error.message);
            }
        },

        get maxMembers() {
            return maxMembers;
        },
    }));

    /* =================================================== conversation list */

    Alpine.data('dvConversationList', ({ unread = 0, total = 0, inboxUrl = null, serverTime = null, intervalMs = 15000, pollInbox = false } = {}) => ({
        unread: Number(unread) || 0,
        total: Number(total) || 0,
        visible: Number(total) || 0,
        q: '',
        type: 'all',
        hasNew: false,
        since: serverTime,
        timer: null,

        init() {
            this._onUnread = (event) => {
                if (typeof event.detail?.count === 'number') this.unread = event.detail.count;
            };
            this._onActivity = (event) => this.touch(event.detail ?? {});
            this._onInbox = (event) => this.applyInbox(event.detail ?? {});
            window.addEventListener('dv:messages-unread', this._onUnread);
            window.addEventListener('dv:chat-activity', this._onActivity);
            window.addEventListener('dv:inbox', this._onInbox);

            if (pollInbox && inboxUrl) {
                this._onVisibility = () => (document.visibilityState === 'visible' ? this.startInbox(true) : clearInterval(this.timer));
                document.addEventListener('visibilitychange', this._onVisibility);
                this.startInbox(false);
            }
        },

        destroy() {
            clearInterval(this.timer);
            window.removeEventListener('dv:messages-unread', this._onUnread);
            window.removeEventListener('dv:chat-activity', this._onActivity);
            window.removeEventListener('dv:inbox', this._onInbox);
            if (this._onVisibility) document.removeEventListener('visibilitychange', this._onVisibility);
        },

        startInbox(immediately) {
            clearInterval(this.timer);
            if (document.visibilityState !== 'visible') return;
            if (immediately) this.pollInbox();
            this.timer = setInterval(() => this.pollInbox(), intervalMs);
        },

        async pollInbox() {
            if (!window.DV || !this.since) return;
            try {
                const target = new URL(inboxUrl, window.location.origin);
                target.searchParams.set('since', this.since);
                const data = await window.DV.request(target.toString(), { method: 'GET' });
                this.applyInbox(data);
                if (typeof data.unread_total === 'number') this.unread = data.unread_total;
            } catch (error) {
                if ([401, 419].includes(error?.status)) clearInterval(this.timer);
            }
        },

        get unreadLabel() {
            return this.unread > 0 ? plural(this.unread, 'unread conversation', 'unread conversations') : 'You’re all caught up';
        },

        get resultLabel() {
            if (!this.q && this.type === 'all') return '';
            return this.visible === 0 ? 'No conversations match' : `${plural(this.visible, 'conversation', 'conversations')} shown`;
        },

        get emptyTitle() {
            if (this.q) return 'No matches';
            return this.type === 'group' ? 'No groups yet' : 'No direct messages yet';
        },

        items() {
            return [...this.$root.querySelectorAll('[data-conversation-item]')];
        },

        setType(type) {
            this.type = type;
            this.apply();
        },

        filter(value) {
            this.q = String(value ?? '').trim().toLowerCase().replace(/^@/, '');
            this.apply();
        },

        apply() {
            let shown = 0;
            for (const el of this.items()) {
                const matchesType = this.type === 'all' || el.dataset.type === this.type;
                const matchesText = !this.q || (el.dataset.search ?? '').includes(this.q);
                el.hidden = !(matchesType && matchesText);
                if (!el.hidden) shown++;
            }
            this.visible = shown;
        },

        rowFor(id) {
            return this.$root.querySelector(`[data-conversation-item="${CSS.escape(String(id ?? ''))}"]`);
        },

        moveToTop(row) {
            const list = row?.parentElement;
            if (list && list.firstElementChild !== row) list.prepend(row);
        },

        setUnread(row, count) {
            if (row.hasAttribute('data-active')) count = 0;
            const badge = row.querySelector('[data-unread-count]');
            const dot = row.querySelector('[data-unread-dot]');
            if (badge) {
                badge.hidden = count < 1;
                badge.querySelector('[data-unread-number]').textContent = count > 99 ? '99+' : String(count);
            }
            if (dot) dot.hidden = count < 1;
            const title = row.querySelector('[data-title]');
            title?.classList.toggle('font-bold', count > 0);
            title?.classList.toggle('font-semibold', count < 1);
            const preview = row.querySelector('[data-preview]');
            preview?.classList.toggle('text-ink', count > 0);
            preview?.classList.toggle('font-semibold', count > 0);
            preview?.classList.toggle('text-ink-2', count < 1);
        },

        /** Rows changed since the last check (from the inbox poll or the open chat's poll). */
        applyInbox({ rows = [], removed = [], server_time: serverTime } = {}) {
            if (serverTime) this.since = serverTime;

            for (const id of removed) {
                const row = this.rowFor(id);
                if (row && !row.hasAttribute('data-active')) {
                    row.remove();
                    this.total = Math.max(0, this.total - 1);
                }
            }

            for (const data of [...rows].reverse()) {
                const row = this.rowFor(data.id);
                if (!row) {
                    this.hasNew = true;
                    continue;
                }
                const preview = row.querySelector('[data-preview]');
                if (preview) preview.textContent = data.preview ?? '';
                const time = row.querySelector('[data-time]');
                if (time && data.time_iso) {
                    time.dateTime = data.time_iso;
                    time.textContent = data.time_short ?? '';
                }
                const title = row.querySelector('[data-title]');
                if (title && data.title) title.textContent = data.title;
                this.setUnread(row, Number(data.unread) || 0);
                this.moveToTop(row);
            }

            this.apply();
        },

        /** Keep the open conversation's row current when a message is sent or received. */
        touch({ conversationId, body = '', mine = false, system = false, sender = '' }) {
            const row = this.rowFor(conversationId);
            if (!row) return;

            const text = body.replace(/\s+/g, ' ').trim();
            const prefix = system ? '' : mine ? 'You: ' : sender ? `${sender}: ` : '';
            const preview = row.querySelector('[data-preview]');
            if (preview) preview.textContent = prefix + (text.length > 70 ? `${text.slice(0, 70)}...` : text);

            const time = row.querySelector('[data-time]');
            if (time) {
                time.textContent = 'just now';
                time.dateTime = new Date().toISOString();
            }

            this.moveToTop(row);
        },
    }));
}
