@props(['sections' => []])

{{--
    Landing-page-only sticky navbar (ZZZ-inspired numbered tabs).
    Section links keep their real route in href (works without JS, middle-click opens the full page);
    resources/js/landing.js intercepts plain clicks and slides the landing stage instead.
--}}
@php($user = auth()->user())

<header class="dv-nav" data-landing-nav x-data="{ drawer: false, search: false }"
    x-on:keydown.escape.window="drawer = false; search = false"
    x-on:landing:navigated.window="drawer = false">
    <nav class="container-dv flex h-16 items-center gap-4 lg:h-[72px] lg:gap-6" aria-label="Main">
        <x-ui.logo :href="route('home')" data-section-link="home" />

        <ul class="dv-tabs" data-landing-tabs>
            @foreach ($sections as $key => $section)
                <li>
                    <a href="{{ $section['href'] }}" class="dv-tab" data-section-link="{{ $key }}" @if ($loop->first) aria-current="true" @endif>
                        <span class="dv-tab__num" aria-hidden="true">{{ $section['number'] }}</span>
                        <span class="dv-tab__label">{{ $section['label'] }}</span>
                    </a>
                </li>
            @endforeach
            <li class="dv-tabs__indicator" aria-hidden="true"></li>
        </ul>

        <div class="ml-auto flex items-center gap-2 lg:ml-0">
            <button type="button" class="icon-btn" x-on:click="search = !search; $nextTick(() => search && $refs.search.querySelector('sakuga-input')?.focus())"
                :aria-expanded="search.toString()" aria-expanded="false" aria-controls="landing-search" aria-label="Search">
                <x-lucide-search class="size-5" aria-hidden="true" />
            </button>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-outline btn-sm hidden sm:inline-flex">Dashboard</a>
                <a href="{{ $user->profileUrl() }}" class="hidden sm:block" aria-label="Your profile">
                    <x-ui.avatar :user="$user" size="sm" />
                </a>
            @else
                <a href="{{ route('login') }}" class="btn btn-outline btn-sm hidden sm:inline-flex">Sign In</a>
                <x-sk.button size="sm" data-landing-href="{{ route('register') }}">Sign Up</x-sk.button>
            @endauth
            <button type="button" class="icon-btn lg:hidden" x-on:click="drawer = true" aria-label="Open menu"
                :aria-expanded="drawer.toString()" aria-expanded="false" aria-controls="landing-menu">
                <x-lucide-menu class="size-5" aria-hidden="true" />
            </button>
        </div>
    </nav>

    <div id="landing-search" x-ref="search" x-show="search" x-cloak x-transition class="border-t border-line bg-white">
        <form action="{{ route('explore') }}" method="GET" role="search" class="container-dv flex items-center gap-3 py-3">
            <x-lucide-search class="size-5 shrink-0 text-ink-3" aria-hidden="true" />
            <x-sk.input name="q" type="search" label="Search projects, artists and commissions" placeholder="Search projects, artists, commissions…" hide-label class="flex-1" />
            <x-sk.button type="submit" size="sm">Search</x-sk.button>
        </form>
    </div>

    {{-- Mobile drawer --}}
    <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu" id="landing-menu">
        <div class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]" x-show="drawer" x-transition.opacity x-on:click="drawer = false"></div>
        <div class="absolute inset-y-0 right-0 flex w-[min(340px,88vw)] flex-col bg-white shadow-lift" x-show="drawer"
            x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full"
            x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full"
            x-trap.inert.noscroll="drawer">
            <div class="flex h-16 items-center justify-between border-b border-line px-5">
                <x-ui.logo :href="route('home')" size="sm" data-section-link="home" />
                <button type="button" class="icon-btn" x-on:click="drawer = false" aria-label="Close menu"><x-lucide-x class="size-5" aria-hidden="true" /></button>
            </div>
            <nav class="flex-1 overflow-y-auto p-4" aria-label="Sections">
                <ul class="space-y-1">
                    @foreach ($sections as $key => $section)
                        <li>
                            <a href="{{ $section['href'] }}" class="dv-drawer-link" data-section-link="{{ $key }}" @if ($loop->first) aria-current="true" @endif>
                                <span class="dv-drawer-link__num" aria-hidden="true">{{ $section['number'] }}</span>
                                {{ $section['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
            <div class="grid gap-2 border-t border-line p-4">
                @auth
                    <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to dashboard</a>
                @else
                    <x-sk.button block data-landing-href="{{ route('register') }}">Sign Up</x-sk.button>
                    <a href="{{ route('login') }}" class="btn btn-outline">Sign In</a>
                @endauth
            </div>
        </div>
    </div>
</header>
