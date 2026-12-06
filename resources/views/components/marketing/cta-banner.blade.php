@props(['icon' => 'users', 'title', 'text' => null, 'headingId' => 'cta-title'])

{{-- Rounded purple gradient call-to-action panel. Put the button(s) in the slot. --}}
{{-- Only the background layer is clipped to the rounded panel, so Sakuga button effects in the slot are never cut off. --}}
<section {{ $attributes->class('relative isolate rounded-[28px] px-6 py-9 text-white shadow-lift sm:px-10 sm:py-11 lg:px-14') }}
    style="background: linear-gradient(135deg, #8B5CF6 0%, #7C3AED 48%, #5B21B6 100%);" aria-labelledby="{{ $headingId }}">
    <div class="decor absolute inset-0 -z-10 overflow-hidden rounded-[28px]" data-decor="background" aria-hidden="true">
    <svg class="h-full w-full" viewBox="0 0 1200 240" preserveAspectRatio="xMaxYMid slice" fill="none" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="{{ $headingId }}-band" x1="0" y1="0" x2="1" y2="0">
                <stop stop-color="#FFFFFF" stop-opacity="0" />
                <stop offset="1" stop-color="#FFFFFF" stop-opacity=".22" />
            </linearGradient>
            <radialGradient id="{{ $headingId }}-glow" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(150 0) scale(420 260)">
                <stop stop-color="#A78BFA" stop-opacity=".9" />
                <stop offset="1" stop-color="#A78BFA" stop-opacity="0" />
            </radialGradient>
        </defs>
        <rect width="1200" height="240" fill="url(#{{ $headingId }}-glow)" />
        <g transform="translate(900 120) rotate(-30)">
            <rect x="-260" y="-80" width="520" height="40" rx="12" fill="url(#{{ $headingId }}-band)" transform="skewX(-26)" />
            <rect x="-180" y="-10" width="480" height="18" rx="8" fill="url(#{{ $headingId }}-band)" transform="skewX(-26)" />
            <rect x="-300" y="40" width="460" height="26" rx="10" fill="url(#{{ $headingId }}-band)" transform="skewX(-26)" />
        </g>
        <circle cx="1120" cy="260" r="200" stroke="#FFFFFF" stroke-opacity=".18" />
        <path transform="translate(1040 54) scale(.4)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="#FFFFFF" fill-opacity=".75" />
    </svg>
    </div>

    <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between md:gap-10">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
            <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/30 backdrop-blur">
                <x-dynamic-component :component="'lucide-'.$icon" class="size-8" aria-hidden="true" />
            </span>
            <div>
                <h2 id="{{ $headingId }}" class="font-display text-[clamp(1.35rem,1.1rem+0.9vw,1.75rem)] font-bold leading-tight tracking-[-0.02em]">{{ $title }}</h2>
                @if ($text)
                    <p class="mt-2 max-w-2xl text-[15.5px] font-medium leading-relaxed text-white">{{ $text }}</p>
                @endif
            </div>
        </div>
        <div class="flex shrink-0 flex-wrap items-center gap-3">
            {{ $slot }}
        </div>
    </div>
</section>
