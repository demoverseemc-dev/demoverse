@props(['code', 'title', 'message', 'icon' => 'compass'])

{{-- Friendly branded error panel used by resources/views/errors/{403,404,419,429}. Actions go in the slot. --}}
<section class="hero-surface relative flex min-h-[calc(100dvh-72px-180px)] items-center overflow-hidden" aria-labelledby="error-title">
    <svg class="decor absolute -right-24 top-0 h-full w-[min(720px,110vw)] opacity-50 sm:opacity-90" viewBox="0 0 520 420" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true" focusable="false">
        <g transform="translate(300 210) rotate(-34)">
            <rect x="-320" y="-110" width="560" height="40" rx="12" fill="#C4B5FD" fill-opacity=".45" transform="skewX(-28)" />
            <rect x="-260" y="-40" width="520" height="70" rx="18" fill="#FFFFFF" fill-opacity=".7" stroke="#A78BFA" stroke-opacity=".45" transform="skewX(-28)" />
            <rect x="-300" y="60" width="440" height="22" rx="8" fill="#A78BFA" fill-opacity=".45" transform="skewX(-28)" />
        </g>
        <circle cx="500" cy="420" r="280" stroke="#C4B5FD" stroke-width="1.2" opacity=".8" />
        <path transform="translate(380 96) scale(.6)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="#8B5CF6" opacity=".85" />
        <circle cx="450" cy="60" r="2.6" fill="#A78BFA" />
        <circle cx="300" cy="140" r="2" fill="#A78BFA" />
    </svg>

    <div class="container-dv relative py-16 sm:py-24">
        <div class="max-w-xl animate-fade-up">
            <div class="flex items-center gap-3">
                <span class="grid size-12 place-items-center rounded-2xl bg-white text-brand-600 shadow-soft ring-1 ring-brand-100">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-6" aria-hidden="true" />
                </span>
                <p class="eyebrow">Error {{ $code }}</p>
            </div>
            <p class="mt-6 font-display text-[clamp(4.5rem,3rem+6vw,7.5rem)] font-extrabold leading-none tracking-[-0.05em] text-gradient" aria-hidden="true">{{ $code }}</p>
            <h1 id="error-title" class="mt-3 font-display text-[clamp(1.6rem,1.3rem+1.2vw,2.3rem)] font-extrabold leading-tight tracking-[-0.03em] text-ink">{{ $title }}</h1>
            <p class="mt-3 max-w-lg text-[17px] leading-relaxed text-ink-2">{{ $message }}</p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                {{ $slot }}
            </div>
        </div>
    </div>
</section>
