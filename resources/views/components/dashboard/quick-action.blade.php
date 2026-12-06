@props(['title', 'description', 'icon', 'href', 'cta', 'primary' => false])

{{-- Quick action card. The primary one carries the Sakuga button; the others are whole-card links. --}}
<div {{ $attributes->class([
    'group relative flex flex-col gap-5 rounded-[var(--radius-card)] border p-5 shadow-soft sm:p-6',
    'border-brand-200 bg-gradient-to-br from-brand-50 via-white to-brand-100' => $primary,
    'card-hover border-line bg-white' => ! $primary,
]) }}>
    <div class="flex items-start gap-4">
        <span @class([
            'grid size-12 shrink-0 place-items-center rounded-2xl',
            'bg-brand-600 text-white shadow-lift' => $primary,
            'bg-brand-50 text-brand-600 ring-1 ring-brand-100' => ! $primary,
        ])>
            <x-dynamic-component :component="'lucide-'.$icon" class="size-6" aria-hidden="true" />
        </span>
        <div class="min-w-0">
            <h3 class="font-display text-base font-bold text-ink">
                @if ($primary)
                    {{ $title }}
                @else
                    <a href="{{ $href }}" class="after:absolute after:inset-0 after:rounded-[var(--radius-card)] after:content-[''] focus-visible:outline-none">{{ $title }}</a>
                @endif
            </h3>
            <p class="mt-1 text-sm leading-relaxed text-ink-2">{{ $description }}</p>
        </div>
    </div>
    <div class="mt-auto">
        @if ($primary)
            <x-sk.button :href="$href" size="sm">{{ $cta }}</x-sk.button>
        @else
            <span class="link-arrow" aria-hidden="true">{{ $cta }} <x-lucide-arrow-right class="size-4" /></span>
        @endif
    </div>
</div>
