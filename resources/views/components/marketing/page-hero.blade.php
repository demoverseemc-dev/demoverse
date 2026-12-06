@props(['eyebrow' => null, 'title', 'lead' => null, 'icon' => null])

{{-- Compact hero band for marketing/legal pages. Extra content (e.g. "Last updated") goes in the slot. --}}
<section {{ $attributes->class('hero-surface relative overflow-hidden') }} aria-labelledby="page-title">
    <svg class="decor absolute -right-16 -top-10 h-[130%] w-[min(560px,90vw)] opacity-60 sm:opacity-100" viewBox="0 0 400 300" fill="none" aria-hidden="true" focusable="false">
        <g transform="translate(220 150) rotate(-34)">
            <rect x="-260" y="-70" width="460" height="34" rx="10" fill="#C4B5FD" fill-opacity=".45" transform="skewX(-28)" />
            <rect x="-180" y="-10" width="380" height="16" rx="6" fill="#A78BFA" fill-opacity=".45" transform="skewX(-28)" />
            <rect x="-220" y="40" width="300" height="10" rx="5" fill="#DDD6FE" fill-opacity=".8" transform="skewX(-28)" />
        </g>
        <circle cx="380" cy="300" r="210" stroke="#C4B5FD" stroke-width="1.1" opacity=".8" />
        <path transform="translate(300 70) scale(.5)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="#8B5CF6" opacity=".85" />
        <circle cx="350" cy="40" r="2.4" fill="#A78BFA" />
        <circle cx="250" cy="120" r="1.8" fill="#A78BFA" />
    </svg>

    <div class="container-dv relative pb-16 pt-12 sm:pb-20 sm:pt-16 lg:pb-24 lg:pt-20">
        <div class="max-w-2xl animate-fade-up">
            @if ($eyebrow)
                <p class="eyebrow flex items-center gap-3">
                    @if ($icon)
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-4 text-brand-600" aria-hidden="true" />
                    @endif
                    {{ $eyebrow }}
                    <span class="h-px w-10 bg-brand-300" aria-hidden="true"></span>
                </p>
            @endif
            <h1 id="page-title" class="mt-4 font-display text-[clamp(2rem,1.4rem+2.6vw,3.25rem)] font-extrabold leading-[1.08] tracking-[-0.03em] text-ink">
                {{ $title }}
            </h1>
            @if ($lead)
                <p class="mt-4 max-w-xl text-[17px] leading-relaxed text-ink-2">{{ $lead }}</p>
            @endif
            {{ $slot }}
        </div>
    </div>

    <x-marketing.curve />
</section>
