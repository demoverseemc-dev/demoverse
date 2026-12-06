@props([
    'variant' => 'triangle',   // triangle | slabs
    'position' => 'right-5 top-5',
])

{{--
    The single, shared decorative brand mark for page headers and empty states.
    - Always small (80px, 96px from lg) and subtle (lavender, 50% opacity), hidden on phones.
    - Intrinsic width/height attributes, so it can never stretch to full width even if CSS fails to load.
    - Sits fully inside its container (no negative offsets), so parents need no overflow clipping —
      Sakuga controls in the same container keep their effects unclipped.
    - Never interactive (pointer-events: none) and hidden from assistive technology.
--}}
<svg
    width="112" height="112" viewBox="0 0 100 100" fill="none"
    aria-hidden="true" focusable="false"
    {{ $attributes->class(['decor pointer-events-none absolute hidden size-20 text-brand-200 opacity-50 md:block lg:size-24', $position]) }}
>
    @if ($variant === 'slabs')
        <path d="M38 96 70 4h14L52 96Z M60 96 92 4h6L66 96Z" fill="currentColor" opacity=".7" />
    @else
        <path d="M50 6 94 84H6L50 6Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
        <path d="M50 30 73 72H27L50 30Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
        <path d="M84 12l1.6 4.4 4.4 1.6-4.4 1.6-1.6 4.4-1.6-4.4-4.4-1.6 4.4-1.6 1.6-4.4Z" fill="currentColor" />
    @endif
</svg>
