@props(['key' => null, 'label' => null])

{{-- Day divider between messages. Cloned by resources/js/components/messages.js for new days. --}}
<div data-day-separator="{{ $key }}" class="flex items-center gap-3 pb-1 pt-7 first:pt-2" role="separator" aria-label="{{ $label }}">
    <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
    <span data-label class="rounded-full border border-line bg-white px-3 py-1 text-xs font-semibold text-ink-2 shadow-soft">{{ $label }}</span>
    <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
</div>
