/**
 * Image uploader (Alpine component "dvUploader").
 *
 * 1. Validates type/size in the browser.
 * 2. Downscales large images on a canvas (WebP) so uploads stay small — the server has no GD/Imagick.
 * 3. Uploads with XMLHttpRequest so *real* byte progress is available:
 *    - when the browser reports a computable length, progress is shown on <sakuga-progress> via el.set(n);
 *    - otherwise an indeterminate spinner is shown (never invented percentages).
 * 4. Stores the returned upload id in a hidden input that the surrounding form submits.
 */
import { errorToast } from './sakuga-bridge';

const ACCEPTED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
const ANIMATED = ['image/gif', 'image/webp'];
const RAW_LIMIT_MB = 30;

export async function downscale(file, maxEdge) {
    if (file.type === 'image/gif' || typeof createImageBitmap !== 'function') return file;

    let bitmap;
    try {
        bitmap = await createImageBitmap(file);
    } catch {
        return file;
    }

    const scale = Math.min(1, maxEdge / Math.max(bitmap.width, bitmap.height));
    if (scale === 1 && file.size < 1_500_000) {
        bitmap.close?.();
        return file;
    }

    const canvas = document.createElement('canvas');
    canvas.width = Math.max(1, Math.round(bitmap.width * scale));
    canvas.height = Math.max(1, Math.round(bitmap.height * scale));
    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.88));
    if (!blob || blob.size >= file.size) return file;

    const name = file.name.replace(/\.[^.]+$/, '') + '.webp';
    return new File([blob], name, { type: 'image/webp' });
}

export default function registerUploader(Alpine) {
    Alpine.data('dvUploader', ({ kind, maxEdge = 2000, maxKb = 8192, endpoint = '/uploads', initialUrl = null, initialId = '', animated = false } = {}) => ({
        previewUrl: initialUrl,
        uploadId: initialId,
        state: initialUrl ? 'existing' : 'idle', // idle | existing | processing | uploading | sent | done | error
        measurable: false,
        error: '',
        fileName: '',
        xhr: null,
        dragging: false,
        removed: false,

        init() {
            this.$refs.progress?.addEventListener('sakuga:done', () => {
                // The bar reached 100% of bytes sent; the server is now storing the file.
                if (this.state === 'uploading') this.state = 'sent';
            });
        },

        destroy() {
            this.xhr?.abort();
        },

        openPicker() {
            this.$refs.file.click();
        },

        async pick(event) {
            const file = event.target.files?.[0];
            event.target.value = '';
            if (file) await this.handle(file);
        },

        async drop(event) {
            this.dragging = false;
            const file = event.dataTransfer?.files?.[0];
            if (file) await this.handle(file);
        },

        fail(message) {
            this.state = 'error';
            this.error = message;
            errorToast(message);
        },

        clear() {
            this.xhr?.abort();
            this.removed = true;
            this.uploadId = '';
            this.previewUrl = null;
            this.state = 'idle';
            this.error = '';
            this.$dispatch('dv-upload-cleared', { kind });
        },

        async handle(original) {
            this.error = '';

            if (animated && !ANIMATED.includes(original.type)) {
                this.fail('Animated images must be a GIF or WebP file.');
                return;
            }
            if (!ACCEPTED.includes(original.type)) {
                this.fail('Please choose a JPG, PNG, WebP or GIF image.');
                return;
            }
            if (original.size > RAW_LIMIT_MB * 1024 * 1024) {
                this.fail(`That image is larger than ${RAW_LIMIT_MB} MB.`);
                return;
            }

            this.state = 'processing';
            this.fileName = original.name;
            // Animated images are uploaded as-is: re-encoding on a canvas would keep only the first frame.
            const file = animated ? original : await downscale(original, maxEdge);

            if (file.size > maxKb * 1024) {
                this.fail(`That image is still larger than ${Math.round(maxKb / 1024)} MB after optimizing. Try a smaller file.`);
                return;
            }

            // Friendly early check against the plan's remaining storage (the server enforces it regardless).
            const plan = window.DV_PLAN;
            if (plan && typeof plan.storage_remaining === 'number' && file.size > plan.storage_remaining) {
                const message =
                    plan.plan === 'premium'
                        ? 'Your storage is full. Remove some files to upload more.'
                        : 'This image doesn’t fit in your remaining free storage. Remove some files or upgrade to Premium.';
                this.state = 'error';
                this.error = message;
                window.dispatchEvent(new CustomEvent('dv-plan-limit', { detail: { key: 'storage', message, premium: plan.plan === 'premium' } }));
                return;
            }

            if (this.previewUrl?.startsWith('blob:')) URL.revokeObjectURL(this.previewUrl);
            this.previewUrl = URL.createObjectURL(file);
            this.upload(file);
        },

        upload(file) {
            const data = new FormData();
            data.append('file', file);
            data.append('kind', kind);

            const progress = this.$refs.progress;
            progress?.reset?.();
            this.measurable = false;
            this.state = 'uploading';

            const xhr = (this.xhr = new XMLHttpRequest());
            xhr.open('POST', endpoint);
            xhr.setRequestHeader('Accept', 'application/json');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]')?.content ?? '');

            xhr.upload.addEventListener('progress', (event) => {
                if (!event.lengthComputable) return;
                this.measurable = true;
                progress?.set?.(event.loaded / event.total);
            });

            xhr.addEventListener('load', () => {
                let body = null;
                try {
                    body = JSON.parse(xhr.responseText);
                } catch {
                    body = null;
                }

                if (xhr.status >= 200 && xhr.status < 300 && body?.id) {
                    if (window.DV_PLAN && typeof window.DV_PLAN.storage_remaining === 'number') {
                        window.DV_PLAN.storage_remaining = Math.max(0, window.DV_PLAN.storage_remaining - file.size);
                    }
                    this.uploadId = body.id;
                    this.removed = false;
                    this.state = 'done';
                    if (this.measurable) progress?.set?.(1);
                    this.$dispatch('dv-uploaded', { kind, id: body.id, url: body.url });
                    return;
                }

                const message =
                    xhr.status === 422
                        ? body?.errors?.file?.[0] ?? body?.message ?? 'That image could not be uploaded.'
                        : xhr.status === 419
                          ? 'Your session expired. Refresh the page and try again.'
                          : xhr.status === 413
                            ? 'That image is too large to upload.'
                            : 'Upload failed. Please try again.';
                this.uploadId = '';

                if (xhr.status === 422 && body?.plan_limit) {
                    // A plan limit (e.g. storage full): explain it in the upgrade dialog instead of an error toast.
                    this.state = 'error';
                    this.error = message;
                    window.dispatchEvent(new CustomEvent('dv-plan-limit', { detail: { ...body.plan_limit, message } }));
                    return;
                }

                this.fail(message);
            });

            xhr.addEventListener('error', () => this.fail('Network error during upload. Check your connection and try again.'));
            xhr.addEventListener('abort', () => {
                if (this.state === 'uploading' || this.state === 'sent') this.state = 'idle';
            });

            xhr.send(data);
        },
    }));
}
