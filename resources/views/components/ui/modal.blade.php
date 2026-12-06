@props(['name', 'title', 'maxWidth' => 'max-w-lg'])

{{--
    Accessible Alpine modal. Open with: $dispatch('open-modal', '{name}'); close with $dispatch('close-modal', '{name}').
    Deliberately NOT a top-layer <dialog>: Sakuga effects draw on a fixed canvas (z-index 2147483000) that must stay
    above the modal, and the browser top layer would cover it.
--}}
<div
    x-data="{ open: false, name: @js($name) }"
    x-on:open-modal.window="if ($event.detail === name) { open = true }"
    x-on:close-modal.window="if ($event.detail === name) { open = false }"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[55] flex items-end justify-center p-0 sm:items-center sm:p-6"
    role="dialog" aria-modal="true" aria-labelledby="modal-{{ $name }}-title"
>
    <div class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]" x-show="open" x-transition.opacity x-on:click="open = false"></div>
    <div
        x-show="open"
        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-trap.inert.noscroll="open"
        {{ $attributes->class(['relative max-h-[92dvh] w-full overflow-y-auto rounded-t-[var(--radius-modal)] border border-line bg-white shadow-lift sm:rounded-[var(--radius-modal)]', $maxWidth]) }}
    >
        <div class="flex items-start justify-between gap-4 border-b border-line px-6 py-5">
            <h2 id="modal-{{ $name }}-title" class="font-display text-lg font-bold text-ink">{{ $title }}</h2>
            <button type="button" class="icon-btn -m-2" x-on:click="open = false" aria-label="Close"><x-lucide-x class="size-5" aria-hidden="true" /></button>
        </div>
        <div class="px-6 py-6">
            {{ $slot }}
        </div>
    </div>
</div>
