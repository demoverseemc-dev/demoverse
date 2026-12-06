@props(['title' => null, 'heading' => null, 'subheading' => null])

{{-- Split-screen authentication layout: form on the left, brand artwork on the right (desktop). --}}
<x-layouts.base :title="$title">
    <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1fr)_minmax(0,1.05fr)]">
        <main id="main" class="flex flex-col px-5 py-6 sm:px-10 lg:px-16">
            <x-ui.logo :href="route('home')" />
            <div class="mx-auto flex w-full max-w-[440px] flex-1 flex-col justify-center py-10">
                @if ($heading)
                    <h1 class="font-display text-3xl font-extrabold tracking-tight text-ink sm:text-[2.1rem]">{{ $heading }}</h1>
                @endif
                @if ($subheading)
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">{{ $subheading }}</p>
                @endif
                <div class="mt-8">
                    {{ $slot }}
                </div>
            </div>
            <p class="text-center text-xs text-ink-2 lg:text-left">
                <a href="{{ route('terms') }}" class="hover:text-brand-700">Terms</a> ·
                <a href="{{ route('privacy') }}" class="hover:text-brand-700">Privacy</a> ·
                <a href="{{ route('contact') }}" class="hover:text-brand-700">Contact</a>
            </p>
        </main>

        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-brand-500 via-brand-600 to-brand-900 lg:block" aria-hidden="true">
            <svg class="decor absolute inset-0 size-full" viewBox="0 0 800 900" preserveAspectRatio="xMidYMid slice" fill="none">
                <defs>
                    <linearGradient id="auth-g1" x1="0" y1="0" x2="1" y2="1">
                        <stop stop-color="#fff" stop-opacity=".28" />
                        <stop offset="1" stop-color="#fff" stop-opacity="0" />
                    </linearGradient>
                </defs>
                <path d="M300 900 700 0h180L480 900Z" fill="url(#auth-g1)" />
                <path d="M520 900 820 220v260L640 900Z" fill="#fff" fill-opacity=".08" />
                <path d="M-40 640 420 120h120L80 640Z" fill="#fff" fill-opacity=".06" />
                <circle cx="610" cy="250" r="190" stroke="#fff" stroke-opacity=".18" />
                <path d="M0 520C220 470 420 560 800 380" stroke="#fff" stroke-opacity=".22" />
                <path d="M600 140l9 26 26 9-26 9-9 26-9-26-26-9 26-9 9-26Z" fill="#fff" fill-opacity=".9" />
                <path d="M160 260l5 14 14 5-14 5-5 14-5-14-14-5 14-5 5-14Z" fill="#fff" fill-opacity=".7" />
            </svg>
            <div class="relative flex h-full flex-col justify-end p-14 text-white">
                <p class="eyebrow !text-white/75">Collaborate · Showcase · Grow</p>
                <p class="mt-4 max-w-md font-display text-4xl font-extrabold leading-tight tracking-tight">Where creativity meets collaboration.</p>
                <p class="mt-4 max-w-md text-[15px] leading-relaxed text-white/80">Share your work, find teammates for your next animation or game, and open your commission queue — all in one place.</p>
            </div>
        </aside>
    </div>
</x-layouts.base>
