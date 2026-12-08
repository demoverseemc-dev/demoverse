@props(['conversation', 'placeholderName' => null])

{{--
    Message composer (dvComposer): native auto-growing <textarea> (sakuga-input is single-line by design), up to
    N images with previews and real upload progress on <sakuga-progress>, the emoji picker, and the original
    <sakuga-button> for Send — its done() plays only after the server stored the message.
--}}
@php
    app(\App\Support\Sakuga::class)->use('progress');
    $attachments = config('demoverse.messaging.attachments');
@endphp

<form method="POST" action="{{ route('messages.store', $conversation) }}" enctype="multipart/form-data"
    {{ $attributes->class('mx-auto w-full max-w-3xl') }}
    x-data="dvComposer({ action: @js(route('messages.store', $conversation)), maxImages: {{ (int) $attachments['max_per_message'] }}, maxKb: {{ (int) $attachments['max_kb'] }}, maxEdge: {{ (int) $attachments['max_edge'] }} })"
    x-on:submit.prevent="send()"
    x-on:dv-emoji="insertEmoji($event.detail.emoji)"
    x-on:dragover.prevent="dragging = true" x-on:dragleave.prevent="dragging = false" x-on:drop.prevent="drop($event)">
    @csrf

    <div x-show="files.length" x-cloak class="mb-2.5 flex gap-2 overflow-x-auto pb-1" role="group" aria-label="Images to send">
        <template x-for="(entry, index) in files" :key="entry.url">
            <div class="relative size-[72px] shrink-0 overflow-hidden rounded-xl bg-surface-2 ring-1 ring-line">
                <img :src="entry.url" :alt="'Image to send: ' + entry.name" class="size-full object-cover">
                <button type="button" x-show="!busy" x-on:click="remove(index)" :aria-label="'Remove ' + entry.name"
                    class="absolute right-1 top-1 grid size-7 place-items-center rounded-full bg-ink/75 text-white shadow-soft hover:bg-ink">
                    <x-lucide-x class="size-3.5" aria-hidden="true" />
                </button>
            </div>
        </template>
    </div>

    {{-- The progress bar is parked off-screen rather than display:none while idle: a hidden Sakuga progress
         would paint its glow at the page's top-left corner on the shared effects canvas. --}}
    <div :class="{ 'mb-2.5': progressVisible && measurable, 'dv-offstage': ! (progressVisible && measurable) }" :aria-hidden="progressVisible && measurable ? 'false' : 'true'" class="dv-offstage">
        <sakuga-progress x-ref="progress" label="Uploading images" done-label="Sent ✓"></sakuga-progress>
    </div>
    <div x-show="progressVisible && ! measurable" x-cloak class="mb-2.5">
        <p class="flex items-center gap-2 text-sm font-semibold text-brand-800" role="status">
            <span class="size-4 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600" aria-hidden="true"></span> Sending images…
        </p>
    </div>

    <div class="relative flex items-end gap-1.5 sm:gap-2" :class="dragging && 'rounded-2xl ring-2 ring-brand-300 ring-offset-4'">
        <div class="flex shrink-0 items-center">
            <input type="file" x-ref="file" class="sr-only" multiple accept="image/jpeg,image/png,image/webp,image/gif" tabindex="-1" aria-hidden="true" x-on:change="pick($event)">
            <button type="button" x-on:click="openPicker()" :disabled="busy || files.length >= {{ (int) $attachments['max_per_message'] }}"
                class="icon-btn size-11 text-ink-2 hover:text-brand-700 disabled:opacity-40" aria-label="Attach images" title="Attach images">
                <x-lucide-image-plus class="size-5" aria-hidden="true" />
            </button>
            <x-messages.emoji-picker />
        </div>

        <div class="min-w-0 flex-1">
            <label for="dv-composer-input" class="sr-only">Message</label>
            <textarea id="dv-composer-input" x-ref="input" name="body" rows="1" maxlength="2000" placeholder="Write a message…"
                autocomplete="off" enterkeyhint="send" aria-describedby="dv-composer-hint dv-composer-error"
                class="control dv-composer-input block max-h-[168px] min-h-[47px] resize-none !rounded-2xl"
                x-on:input="autosize(); error = ''; $el.removeAttribute('aria-invalid')" x-on:keydown="onKeydown($event)" x-on:paste="paste($event)"></textarea>
        </div>

        <x-sk.button type="submit" x-ref="send" class="shrink-0">
            <x-lucide-send class="size-4" aria-hidden="true" /> <span class="sr-only sm:not-sr-only">Send</span>
        </x-sk.button>
    </div>

    <p id="dv-composer-error" class="field-error mt-1.5 px-1" role="alert" x-text="error"></p>
    <p id="dv-composer-hint" class="mt-1 hidden px-1 text-xs text-ink-2 sm:block">
        Enter to send · Shift + Enter for a new line · Up to {{ (int) $attachments['max_per_message'] }} images ·
        {{ $placeholderName ? 'Only you and '.$placeholderName.' can see these messages.' : 'Only group members can see these messages.' }}
    </p>
</form>
