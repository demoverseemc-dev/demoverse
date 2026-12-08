@props(['item', 'frame' => 'aspect-[4/3]'])

{{-- Portfolio artwork tile. Links to the accessible detail page. Expects: category eager-loaded (optional).
     `frame` sets the image shape; an empty frame keeps the artwork's own proportions (masonry layout). --}}
<a href="{{ route('portfolio.show', $item) }}" {{ $attributes->class('group relative block overflow-hidden rounded-2xl border border-line bg-white shadow-soft focus-visible:ring-4 focus-visible:ring-brand-200') }}>
    <div class="media-frame {{ $frame }}">
        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title }}" loading="lazy" decoding="async" width="640" height="480" @if ($frame === '') style="height: auto" @endif>
    </div>
    <div class="flex items-start justify-between gap-3 p-4">
        <div class="min-w-0">
            <h3 class="truncate font-display text-[15px] font-bold text-ink">{{ $item->title }}</h3>
            <p class="mt-0.5 text-xs text-ink-2">
                @if ($item->category){{ $item->category->name }} · @endif{{ ($item->created_on ?? $item->created_at)->format('M j, Y') }}
            </p>
        </div>
        @unless ($item->is_public)
            <span class="badge badge-neutral" title="Only you can see this artwork"><x-lucide-lock class="size-3" aria-hidden="true" /> Private</span>
        @endunless
    </div>
</a>
