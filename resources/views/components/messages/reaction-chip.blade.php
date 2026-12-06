@props(['reaction' => null])

{{-- A reaction count chip; pressing it toggles your own reaction. Empty version is a JS clone source. --}}
@php
    $label = $reaction
        ? (implode(', ', $reaction['names']) ?: $reaction['count'].' people').' reacted with '.$reaction['emoji']
        : '';
@endphp

<button type="button" data-reaction-chip
    @if ($reaction) data-emoji="{{ $reaction['emoji'] }}" title="{{ $label }}" @endif
    aria-pressed="{{ ($reaction['mine'] ?? false) ? 'true' : 'false' }}"
    class="inline-flex h-7 items-center gap-1 rounded-full border border-line bg-white px-2 text-[13px] font-semibold text-ink-2 shadow-soft transition-colors hover:border-brand-200 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-400 aria-pressed:border-brand-300 aria-pressed:bg-brand-50 aria-pressed:text-brand-800">
    <span data-emoji aria-hidden="true" class="text-[15px] leading-none">{{ $reaction['emoji'] ?? '' }}</span>
    <span data-count aria-hidden="true" class="tabular-nums">{{ $reaction['count'] ?? '' }}</span>
    <span data-label class="sr-only">{{ $reaction ? $label.'. '.(($reaction['mine'] ?? false) ? 'Remove your reaction' : 'Add this reaction').'.' : '' }}</span>
</button>
