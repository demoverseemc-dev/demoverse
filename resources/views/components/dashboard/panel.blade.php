@props(['title', 'icon' => null, 'href' => null, 'linkLabel' => 'View all', 'count' => null, 'headingId' => null])

{{-- Dashboard section card: icon + title header, optional count badge and "view all" link. Overflow stays visible for Sakuga effects. --}}
<section {{ $attributes->class('card flex flex-col p-5 sm:p-6') }} @if ($headingId) aria-labelledby="{{ $headingId }}" @endif>
    <header class="mb-5 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <div class="flex min-w-0 items-center gap-3">
            @if ($icon)
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
                </span>
            @endif
            <h2 @if ($headingId) id="{{ $headingId }}" @endif class="truncate font-display text-lg font-bold tracking-tight text-ink">{{ $title }}</h2>
            {{ $badge ?? '' }}
        </div>
        @if ($href)
            <a href="{{ $href }}" class="link-arrow shrink-0">
                {{ $linkLabel }}
                <x-lucide-arrow-right class="size-4" aria-hidden="true" />
            </a>
        @endif
    </header>
    <div class="flex-1">
        {{ $slot }}
    </div>
</section>
