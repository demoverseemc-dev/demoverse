@props([
    'name',                 // hidden input name that receives the upload id, e.g. "cover_upload_id"
    'kind',                 // avatar | cover | portfolio | project | commission (config/demoverse.php)
    'label',
    'current' => null,      // URL of the current image (edit forms)
    'aspect' => 'aspect-[16/9]',
    'hint' => 'JPG, PNG, WebP or GIF. Large images are optimized before upload.',
    'required' => false,
    'round' => false,
    'animated' => false,   // keep GIF/WebP animation: no re-encode, GIF/WebP only
])

{{--
    Image picker with real upload progress.
    - Uses <sakuga-progress> with el.set(loaded/total) only when the browser reports measurable progress.
    - Falls back to an indeterminate spinner otherwise (no invented percentages).
    - Listens for `sakuga:done` (bytes sent) before the server confirms the stored file.
--}}
@php
    app(\App\Support\Sakuga::class)->use('progress');
    $config = config('demoverse.uploads.kinds.'.$kind);
    $id = 'up-'.$name;
    $error = $errors->first($name);
@endphp

<div {{ $attributes->class('min-w-0') }}
    x-data="dvUploader({ kind: @js($kind), maxEdge: {{ $config['max_edge'] ?? 2000 }}, maxKb: {{ config('demoverse.uploads.max_kb') }}, endpoint: @js(route('uploads.store')), initialUrl: @js($current), initialId: @js(old($name, '')), animated: @js((bool) $animated) })">
    <p class="field-label" id="{{ $id }}-label">
        {{ $label }}
        @if ($required)
            <span class="text-brand-600" aria-hidden="true">*</span>
        @endif
    </p>

    <input type="hidden" name="{{ $name }}" x-model="uploadId">
    {{-- "1" when the user removed the existing image without choosing a new one. --}}
    <input type="hidden" name="remove_{{ $name }}" :value="removed ? '1' : ''">
    <input type="file" x-ref="file" class="sr-only" accept="{{ $animated ? 'image/gif,image/webp' : 'image/jpeg,image/png,image/webp,image/gif' }}" x-on:change="pick($event)" id="{{ $id }}" aria-labelledby="{{ $id }}-label" tabindex="-1">

    <div
        role="button" tabindex="0"
        aria-describedby="{{ $id }}-hint"
        x-on:click="openPicker()" x-on:keydown.enter.prevent="openPicker()" x-on:keydown.space.prevent="openPicker()"
        x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false" x-on:drop.prevent="drop($event)"
        :class="dragging ? 'border-brand-500 bg-brand-50' : 'border-line-strong hover:border-brand-300'"
        @class([
            'group relative grid cursor-pointer place-items-center overflow-hidden border-2 border-dashed bg-surface-2 transition-colors',
            $aspect,
            'rounded-full' => $round,
            'rounded-2xl' => ! $round,
        ])
    >
        <template x-if="previewUrl">
            <img :src="previewUrl" alt="Selected image preview" class="absolute inset-0 size-full object-cover">
        </template>
        <div x-show="!previewUrl" class="flex flex-col items-center gap-2 p-6 text-center">
            <span class="grid size-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-soft ring-1 ring-brand-100">
                <x-lucide-image class="size-5" aria-hidden="true" />
            </span>
            <span class="text-sm font-semibold text-ink">Click or drop an image</span>
        </div>
        <div x-show="previewUrl" x-cloak class="absolute inset-x-0 bottom-0 flex justify-center bg-gradient-to-t from-black/55 to-transparent p-3 opacity-0 transition-opacity group-hover:opacity-100 group-focus-visible:opacity-100">
            <span class="badge bg-white/90 text-ink"><x-lucide-refresh-cw class="size-3.5" aria-hidden="true" /> Replace</span>
        </div>
        <div x-show="state === 'processing' || (state === 'uploading' && !measurable) || state === 'sent'" x-cloak class="absolute inset-0 grid place-items-center bg-white/70 backdrop-blur-[2px]" role="status">
            <span class="flex items-center gap-2 text-sm font-semibold text-brand-800">
                <span class="size-4 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600" aria-hidden="true"></span>
                <span x-text="state === 'processing' ? 'Optimizing…' : (state === 'sent' ? 'Saving…' : 'Uploading…')"></span>
            </span>
        </div>
    </div>

    {{-- Parked off-screen (not display:none) while idle: a hidden Sakuga progress would paint its glow at the
         page's top-left corner on the shared effects canvas. --}}
    <div :class="{ 'mt-3': measurable && (state === 'uploading' || state === 'sent' || state === 'done'), 'dv-offstage': ! (measurable && (state === 'uploading' || state === 'sent' || state === 'done')) }"
        :aria-hidden="measurable && (state === 'uploading' || state === 'sent' || state === 'done') ? 'false' : 'true'" class="dv-offstage">
        <sakuga-progress x-ref="progress" label="Uploading {{ strtolower($label) }}" done-label="Uploaded ✓"></sakuga-progress>
    </div>

    <div class="mt-2 flex items-start justify-between gap-3">
        <p id="{{ $id }}-hint" class="field-hint">{{ $hint }}</p>
        <button type="button" x-show="previewUrl && state !== 'uploading'" x-cloak x-on:click="clear()" class="btn btn-ghost btn-sm shrink-0">
            <x-lucide-x class="size-4" aria-hidden="true" /> Remove
        </button>
    </div>
    <p class="field-error" data-error-for="{{ $name }}" role="alert" x-text="error || @js($error)">{{ $error }}</p>
</div>
