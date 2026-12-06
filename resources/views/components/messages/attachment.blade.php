@props(['attachment' => null, 'index' => 0, 'total' => 1, 'who' => 'them'])

{{-- One image thumbnail inside a message; opens the accessible viewer. Empty version is a JS clone source. --}}
@php
    $ratio = $attachment && $attachment['width'] && $attachment['height']
        ? number_format(min(1.9, max(0.6, $attachment['width'] / $attachment['height'])), 3, '.', '')
        : null;
@endphp

<button type="button" data-attachment
    @if ($attachment)
        data-full="{{ $attachment['url'] }}" data-download="{{ $attachment['download_url'] }}" data-name="{{ $attachment['name'] }}"
        aria-label="Open image {{ $index + 1 }} of {{ $total }}"
        @if ($total === 1 && $ratio) style="--dv-ar: {{ $ratio }}" @endif
    @endif
    class="dv-media-item group/img relative block overflow-hidden rounded-2xl bg-surface-2 ring-1 ring-line focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
    <img @if ($attachment) src="{{ $attachment['url'] }}" alt="Image {{ $index + 1 }} of {{ $total }} sent by {{ $who }}" @if ($attachment['width']) width="{{ $attachment['width'] }}" height="{{ $attachment['height'] }}" @endif @else alt="" @endif
        loading="lazy" decoding="async" class="block size-full object-cover transition-transform duration-300 group-hover/img:scale-[1.03]">
</button>
