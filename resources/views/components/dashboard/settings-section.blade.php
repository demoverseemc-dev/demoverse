@props(['anchor', 'title', 'description' => null, 'icon' => null])

{{-- One settings section (anchor target for the in-page nav). No overflow clipping: Sakuga toggles draw above their switch. --}}
<section id="{{ $anchor }}" data-settings-section aria-labelledby="{{ $anchor }}-title" {{ $attributes->class('card scroll-mt-36 p-5 sm:p-8 md:scroll-mt-28') }}>
    <header class="flex items-start gap-4 border-b border-line pb-5">
        @if ($icon)
            <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
            </span>
        @endif
        <div class="min-w-0">
            <h2 id="{{ $anchor }}-title" class="font-display text-xl font-bold tracking-tight text-ink">{{ $title }}</h2>
            @if ($description)
                <p class="mt-1 text-[15px] leading-relaxed text-ink-2">{{ $description }}</p>
            @endif
        </div>
    </header>
    <div class="pt-6">
        {{ $slot }}
    </div>
</section>
