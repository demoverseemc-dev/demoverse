/**
 * Project gallery editor (Alpine component "dvMediaManager").
 *
 * - Photos: optimized in the browser (same canvas/WebP pass as the image uploader), then uploaded with
 *   real XHR progress. The server enforces the plan's photo limit and storage; the browser only pre-checks.
 * - Videos: length and size are pre-checked from the file's metadata, a poster frame is captured on a canvas,
 *   then the file is sent in chunks (resumable: a 409 tells us where to continue). The server re-checks the
 *   real type, length and size before the video is added.
 * - Order: drag and drop (mouse), or the move buttons (keyboard / touch). Saved immediately.
 */
import { downscale } from '../uploader';
import { errorToast, request, toast, confirmDialog } from '../sakuga-bridge';

const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const VIDEO_TYPES = ['video/mp4', 'video/quicktime', 'video/webm'];
const RAW_IMAGE_LIMIT = 30 * 1024 * 1024;

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function formatBytes(bytes) {
    const units = ['B', 'KB', 'MB', 'GB'];
    let value = bytes;
    let unit = 0;
    while (value >= 1024 && unit < units.length - 1) {
        value /= 1024;
        unit++;
    }
    return `${value.toFixed(unit >= 2 ? 1 : 0).replace(/\.0$/, '')} ${units[unit]}`;
}

function formatSeconds(total) {
    return total >= 60 && total % 60 === 0 ? `${total / 60} min` : `${Math.round(total)} sec`;
}

function planLimit(detail) {
    window.dispatchEvent(new CustomEvent('dv-plan-limit', { detail }));
}

/** Read a video's duration and a poster frame (as a WebP/JPEG blob) in the browser. */
function inspectVideo(file) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const video = document.createElement('video');
        let settled = false;
        const finish = (result) => {
            if (settled) return;
            settled = true;
            URL.revokeObjectURL(url);
            video.removeAttribute('src');
            video.load();
            resolve(result);
        };

        video.preload = 'metadata';
        video.muted = true;
        video.playsInline = true;
        video.src = url;

        video.addEventListener('error', () => finish({ duration: null, poster: null }));
        video.addEventListener('loadedmetadata', () => {
            const duration = Number.isFinite(video.duration) ? video.duration : null;
            const target = duration ? Math.min(1, duration / 10) : 0;
            video.addEventListener(
                'seeked',
                () => {
                    try {
                        const maxEdge = 1280;
                        const scale = Math.min(1, maxEdge / Math.max(video.videoWidth || 1, video.videoHeight || 1));
                        const canvas = document.createElement('canvas');
                        canvas.width = Math.max(1, Math.round((video.videoWidth || 640) * scale));
                        canvas.height = Math.max(1, Math.round((video.videoHeight || 360) * scale));
                        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                        canvas.toBlob((blob) => finish({ duration, poster: blob }), 'image/webp', 0.82);
                    } catch {
                        finish({ duration, poster: null });
                    }
                },
                { once: true },
            );
            try {
                video.currentTime = target;
            } catch {
                finish({ duration, poster: null });
            }
        });

        setTimeout(() => finish({ duration: null, poster: null }), 15000);
    });
}

/** XHR POST with upload progress. Resolves { status, body }. */
function postWithProgress(url, formData, onProgress, onXhr) {
    return new Promise((resolve) => {
        const xhr = new XMLHttpRequest();
        onXhr?.(xhr);
        xhr.open('POST', url);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
        xhr.upload.addEventListener('progress', (event) => {
            if (event.lengthComputable) onProgress(event.loaded / event.total);
        });
        xhr.addEventListener('load', () => {
            let body = null;
            try {
                body = JSON.parse(xhr.responseText);
            } catch {
                body = null;
            }
            resolve({ status: xhr.status, body });
        });
        xhr.addEventListener('error', () => resolve({ status: 0, body: null }));
        xhr.addEventListener('abort', () => resolve({ status: -1, body: null }));
        xhr.send(formData);
    });
}

function failureMessage(status, body, fallback) {
    if (status === 0) return 'Network error. Check your connection and try again.';
    if (status === 413) return 'That file is too large to upload.';
    if (status === 419) return 'Your session expired. Refresh the page and try again.';
    if (status === 429) return body?.message || 'Too many uploads at once. Please wait a moment.';
    return body?.errors?.file?.[0] ?? body?.message ?? fallback;
}

export default function registerMediaManager(Alpine) {
    Alpine.data('dvMediaManager', (config) => ({
        items: config.items ?? [],
        pending: [],
        usage: config.usage,
        limits: config.limits,
        endpoints: config.endpoints,
        dragId: null,
        dragging: false,
        savingOrder: false,
        announcement: '',

        get photoCount() {
            return this.items.filter((item) => item.type === 'image').length;
        },

        get pendingPhotos() {
            return this.pending.filter((entry) => entry.type === 'image' && entry.status !== 'error').length;
        },

        get photosLeft() {
            return Math.max(0, this.usage.limit - this.photoCount - this.pendingPhotos);
        },

        get busy() {
            return this.pending.some((entry) => entry.status === 'uploading' || entry.status === 'processing');
        },

        openPicker() {
            this.$refs.picker.click();
        },

        pick(event) {
            const files = Array.from(event.target.files ?? []);
            event.target.value = '';
            this.addFiles(files);
        },

        drop(event) {
            this.dragging = false;
            if (this.dragId !== null) return; // a reorder drag, not files
            this.addFiles(Array.from(event.dataTransfer?.files ?? []));
        },

        addFiles(files) {
            const images = files.filter((file) => IMAGE_TYPES.includes(file.type));
            const videos = files.filter((file) => VIDEO_TYPES.includes(file.type));
            const rejected = files.length - images.length - videos.length;

            if (rejected > 0) {
                errorToast(rejected === 1 ? 'That file type isn’t supported. Use JPG, PNG, WebP, GIF, MP4, MOV or WebM.' : `${rejected} files were skipped (unsupported type).`);
            }

            const room = this.photosLeft;
            if (images.length > room) {
                const message =
                    room === 0
                        ? this.galleryFullMessage()
                        : `Only ${room} more ${room === 1 ? 'photo fits' : 'photos fit'} in this gallery. The first ${room} will be added.`;
                if (room === 0 || !this.usage.premium) {
                    planLimit({ key: 'photos_per_project', message, premium: this.usage.premium, upgrade_url: this.limits.upgrade_url });
                } else {
                    errorToast(message);
                }
            }

            images.slice(0, room).forEach((file) => this.uploadPhoto(file));
            videos.forEach((file) => this.uploadVideo(file));
        },

        galleryFullMessage() {
            return this.usage.premium
                ? `This gallery is full (${this.usage.limit} photos). Remove a photo to add another.`
                : `Free galleries hold ${this.usage.limit} photos. Upgrade to Premium for up to ${this.limits.premium_photos}.`;
        },

        newEntry(type, file) {
            const entry = Alpine.reactive({
                key: `${Date.now()}-${Math.random().toString(36).slice(2)}`,
                type,
                name: file.name,
                status: 'processing', // processing | uploading | saving | error
                progress: 0,
                error: '',
                previewUrl: null,
                xhr: null,
                canceled: false,
                uploadId: null,
            });
            this.pending.push(entry);
            return entry;
        },

        removeEntry(entry) {
            if (entry.previewUrl?.startsWith('blob:')) URL.revokeObjectURL(entry.previewUrl);
            this.pending = this.pending.filter((candidate) => candidate.key !== entry.key);
        },

        fail(entry, message, planLimitBlock = null) {
            entry.status = 'error';
            entry.error = message;
            if (planLimitBlock) {
                planLimit({ ...planLimitBlock, message });
            } else {
                errorToast(message);
            }
        },

        added(entry, body) {
            this.items.push(body.media);
            if (body.usage) this.usage = body.usage;
            this.removeEntry(entry);
            this.announcement = `${body.media.type === 'video' ? 'Video' : 'Photo'} added. ${this.items.length} items in the gallery.`;
        },

        async uploadPhoto(original) {
            const entry = this.newEntry('image', original);

            if (original.size > RAW_IMAGE_LIMIT) {
                this.fail(entry, `${original.name} is larger than 30 MB.`);
                return;
            }

            const file = await downscale(original, this.limits.max_edge);
            entry.previewUrl = URL.createObjectURL(file);

            if (file.size > this.limits.max_image_bytes) {
                this.fail(entry, `${original.name} is still larger than ${formatBytes(this.limits.max_image_bytes)} after optimizing.`);
                return;
            }

            if (typeof window.DV_PLAN?.storage_remaining === 'number' && file.size > window.DV_PLAN.storage_remaining) {
                this.fail(entry, 'This photo doesn’t fit in your remaining storage.', { key: 'storage', premium: window.DV_PLAN.plan === 'premium', upgrade_url: this.limits.upgrade_url });
                return;
            }

            const data = new FormData();
            data.append('file', file);
            entry.status = 'uploading';

            const { status, body } = await postWithProgress(this.endpoints.photos, data, (fraction) => (entry.progress = fraction), (xhr) => (entry.xhr = xhr));

            if (status === -1) {
                this.removeEntry(entry);
                return;
            }
            if (status === 201 && body?.media) {
                if (typeof window.DV_PLAN?.storage_remaining === 'number') window.DV_PLAN.storage_remaining = Math.max(0, window.DV_PLAN.storage_remaining - file.size);
                this.added(entry, body);
                return;
            }
            this.fail(entry, failureMessage(status, body, 'The photo could not be uploaded.'), body?.plan_limit ?? null);
        },

        async uploadVideo(file) {
            const entry = this.newEntry('video', file);

            if (file.size > this.limits.video_max_bytes) {
                this.fail(entry, this.usage.premium ? `Videos can be up to ${formatBytes(this.limits.video_max_bytes)}.` : `Free plan videos can be up to ${formatBytes(this.limits.video_max_bytes)}. Upgrade to Premium for up to ${formatBytes(this.limits.premium_video_bytes)}.`, this.usage.premium ? null : { key: 'video_size', premium: false, upgrade_url: this.limits.upgrade_url });
                return;
            }

            const { duration, poster } = await inspectVideo(file);

            if (duration !== null && duration > this.limits.video_max_seconds + 0.5) {
                this.fail(entry, this.usage.premium ? `Videos can be up to ${formatSeconds(this.limits.video_max_seconds)} long.` : `Free plan videos can be up to ${formatSeconds(this.limits.video_max_seconds)}. Upgrade to Premium for videos up to ${formatSeconds(this.limits.premium_video_seconds)}.`, this.usage.premium ? null : { key: 'video_length', premium: false, upgrade_url: this.limits.upgrade_url });
                return;
            }

            if (poster) entry.previewUrl = URL.createObjectURL(poster);
            entry.status = 'uploading';

            // 1. Poster frame (a normal image upload; optional if the browser could not capture one).
            let thumbnailId = null;
            if (poster) {
                const data = new FormData();
                data.append('file', new File([poster], 'poster.webp', { type: poster.type || 'image/webp' }));
                data.append('kind', 'video_thumbnail');
                const { status, body } = await postWithProgress(this.endpoints.uploads, data, () => {});
                if (status === 201 && body?.id) thumbnailId = body.id;
            }

            // 2. Open the upload session (checks the plan and storage before any bytes are sent).
            let session;
            try {
                session = await request(this.endpoints.videoStart, { body: { name: file.name, size: file.size, type: file.type } });
            } catch (error) {
                this.fail(entry, error.data?.errors?.file?.[0] ?? error.message, error.data?.plan_limit ?? null);
                return;
            }
            entry.uploadId = session.id;

            // 3. Send the chunks in order, resuming after interruptions.
            let offset = session.received ?? 0;
            let retries = 0;
            while (offset < file.size) {
                if (entry.canceled) return;
                const chunk = file.slice(offset, offset + session.chunk_bytes);
                let response;
                try {
                    response = await fetch(`${this.endpoints.videoBase}/${session.id}/chunks?offset=${offset}`, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { Accept: 'application/json', 'Content-Type': 'application/octet-stream', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                        body: chunk,
                    });
                } catch {
                    response = null;
                }

                if (response?.ok) {
                    const body = await response.json();
                    offset = body.received;
                    entry.progress = offset / file.size;
                    retries = 0;
                    continue;
                }

                const body = response ? await response.json().catch(() => null) : null;
                if (response?.status === 409 && typeof body?.expected_offset === 'number') {
                    offset = body.expected_offset;
                    continue;
                }
                if (!response || response.status >= 500 || response.status === 429) {
                    if (++retries <= 4) {
                        await new Promise((resolve) => setTimeout(resolve, 1000 * retries));
                        continue;
                    }
                }
                this.fail(entry, failureMessage(response?.status ?? 0, body, 'The video upload stopped. Please try again.'));
                return;
            }

            // 4. Finish: the server checks the real type, length and size, then adds it to the gallery.
            entry.status = 'saving';
            try {
                const body = await request(`${this.endpoints.videoBase}/${session.id}/complete`, { body: { thumbnail_upload_id: thumbnailId } });
                if (typeof window.DV_PLAN?.storage_remaining === 'number') window.DV_PLAN.storage_remaining = Math.max(0, window.DV_PLAN.storage_remaining - file.size);
                this.added(entry, body);
            } catch (error) {
                this.fail(entry, error.data?.errors?.file?.[0] ?? error.message, error.data?.plan_limit ?? null);
            }
        },

        async cancelEntry(entry) {
            entry.canceled = true;
            entry.xhr?.abort();
            if (entry.uploadId) {
                request(`${this.endpoints.videoBase}/${entry.uploadId}`, { method: 'DELETE' }).catch(() => {});
            }
            this.removeEntry(entry);
        },

        /* ----- ordering ----- */

        dragStart(event, id) {
            this.dragId = id;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', String(id));
        },

        dragEnter(id) {
            if (this.dragId === null || this.dragId === id) return;
            const from = this.items.findIndex((item) => item.id === this.dragId);
            const to = this.items.findIndex((item) => item.id === id);
            if (from < 0 || to < 0) return;
            const [moved] = this.items.splice(from, 1);
            this.items.splice(to, 0, moved);
        },

        dragEnd() {
            if (this.dragId === null) return;
            this.dragId = null;
            this.saveOrder();
        },

        move(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.items.length) return;
            const [moved] = this.items.splice(index, 1);
            this.items.splice(target, 0, moved);
            this.announcement = `Moved to position ${target + 1} of ${this.items.length}.`;
            this.saveOrder();
            this.$nextTick(() => this.$root.querySelector(`[data-media-id="${moved.id}"] [data-move="${delta < 0 ? 'left' : 'right'}"]`)?.focus());
        },

        async saveOrder() {
            this.savingOrder = true;
            try {
                await request(this.endpoints.order, { method: 'PUT', body: { order: this.items.map((item) => item.id) } });
            } catch (error) {
                errorToast(error.data?.errors?.order?.[0] ?? error.message);
            } finally {
                this.savingOrder = false;
            }
        },

        /* ----- captions & removal ----- */

        async saveCaption(item, value) {
            const caption = value.trim();
            if ((item.caption ?? '') === caption) return;
            try {
                const body = await request(`${this.endpoints.mediaBase}/${item.id}`, { method: 'PATCH', body: { caption } });
                Object.assign(item, body.media);
                toast('Caption saved');
            } catch (error) {
                errorToast(error.data?.errors?.caption?.[0] ?? error.message);
            }
        },

        async remove(item) {
            const ok = await confirmDialog({
                title: item.type === 'video' ? 'Remove this video?' : 'Remove this photo?',
                body: 'It will be deleted from the gallery and your storage.',
                confirmLabel: 'Remove',
            });
            if (!ok) return;
            try {
                const body = await request(`${this.endpoints.mediaBase}/${item.id}`, { method: 'DELETE' });
                this.items = this.items.filter((candidate) => candidate.id !== item.id);
                if (body.usage) this.usage = body.usage;
                toast(body.message ?? 'Removed');
            } catch (error) {
                errorToast(error.message);
            }
        },
    }));
}
