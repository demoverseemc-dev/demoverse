@props(['title' => null, 'description' => null])

@php
    $navCategories = \App\Models\Category::query()->orderBy('sort_order')->get(['name', 'slug', 'icon']);
    $user = auth()->user();
    $links = [
        ['route' => 'projects.index', 'label' => 'Projects', 'active' => 'projects.*'],
        ['route' => 'artists.index', 'label' => 'Artists', 'active' => 'artists.*'],
        ['route' => 'commissions.index', 'label' => 'Commissions', 'active' => 'commissions.*'],
    ];
@endphp

<x-layouts.base :title="$title" :description="$description">
    <x-slot:head>
        {{-- Error pages (403/404/419/429) can be reached from the signed-in shell, which opts into page transitions
             while this layout does not. The browser then aborts the transition on its own and reports the rejection
             as an uncaught error; only that exact browser-generated rejection is silenced. --}}
        <script>
            addEventListener('unhandledrejection', function (event) {
                var reason = event.reason;
                if (reason && reason.name === 'InvalidStateError' && /ViewTransition opt-in disabled/.test(String(reason.message))) { event.preventDefault(); }
            });
        </script>
    </x-slot:head>
    <div x-data="{ drawer: false, search: false }" x-on:keydown.escape.window="drawer = false; search = false" class="flex min-h-dvh flex-col">
        <header class="sticky top-0 z-40 border-b border-line bg-white/90 shadow-nav backdrop-blur supports-[backdrop-filter]:bg-white/80">
            <nav class="container-dv flex h-[72px] items-center gap-6" aria-label="Main">
                <x-ui.logo :href="route('home')" />

                <ul class="mx-auto hidden items-center gap-7 lg:flex">
                    <li class="relative" x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false">
                        <button type="button" class="nav-link" x-on:click="open = !open" :aria-expanded="open" aria-haspopup="true"
                            @if (request()->routeIs('explore')) aria-current="page" @endif>
                            Explore
                            <x-lucide-chevron-down class="size-4 transition-transform" ::class="open && 'rotate-180'" aria-hidden="true" />
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.top class="absolute left-1/2 top-full z-50 mt-3 w-72 -translate-x-1/2 rounded-2xl border border-line bg-white p-2 shadow-lift">
                            <a href="{{ route('explore') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold text-ink hover:bg-brand-50">
                                <x-lucide-compass class="size-4 text-brand-600" aria-hidden="true" /> Everything
                            </a>
                            @foreach ($navCategories as $category)
                                <a href="{{ route('explore', ['category' => $category->slug]) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-ink-2 hover:bg-brand-50 hover:text-ink">
                                    <x-dynamic-component :component="'lucide-'.$category->icon" class="size-4 text-brand-500" aria-hidden="true" />
                                    {{ $category->name }}
                                </a>
                            @endforeach
                        </div>
                    </li>
                    @foreach ($links as $link)
                        <li>
                            <a href="{{ route($link['route']) }}" class="nav-link" @if (request()->routeIs($link['active'])) aria-current="page" @endif>{{ $link['label'] }}</a>
                        </li>
                    @endforeach
                </ul>

                <div class="ml-auto flex items-center gap-2 lg:ml-0">
                    <button type="button" class="icon-btn" x-on:click="search = !search; $nextTick(() => search && $refs.search.querySelector('sakuga-input')?.focus())" :aria-expanded="search" aria-controls="site-search" aria-label="Search">
                        <x-lucide-search class="size-5" aria-hidden="true" />
                    </button>
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-outline btn-sm hidden sm:inline-flex">Dashboard</a>
                        <a href="{{ $user->profileUrl() }}" class="hidden sm:block" aria-label="Your profile">
                            <x-ui.avatar :user="$user" size="sm" />
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-outline btn-sm hidden sm:inline-flex">Sign In</a>
                        <x-sk.button :href="route('register')" size="sm" class="hidden sm:inline-block">Sign Up</x-sk.button>
                    @endauth
                    <button type="button" class="icon-btn lg:hidden" x-on:click="drawer = true" aria-label="Open menu" :aria-expanded="drawer" aria-controls="mobile-menu">
                        <x-lucide-menu class="size-5" aria-hidden="true" />
                    </button>
                </div>
            </nav>

            <div id="site-search" x-ref="search" x-show="search" x-cloak x-transition class="border-t border-line bg-white">
                <form action="{{ route('explore') }}" method="GET" role="search" class="container-dv flex items-center gap-3 py-3">
                    <x-lucide-search class="size-5 shrink-0 text-ink-3" aria-hidden="true" />
                    <x-sk.input name="q" type="search" label="Search projects, artists and commissions" placeholder="Search projects, artists, commissions…" :value="is_string(request('q')) ? request('q') : ''" hide-label class="flex-1" />
                    <x-sk.button type="submit" size="sm">Search</x-sk.button>
                </form>
            </div>
        </header>

        {{-- Mobile navigation drawer --}}
        <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu" id="mobile-menu">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]" x-show="drawer" x-transition.opacity x-on:click="drawer = false"></div>
            <div class="absolute inset-y-0 right-0 flex w-[min(340px,88vw)] flex-col bg-white shadow-lift" x-show="drawer" x-transition:enter="transition duration-200" x-transition:enter-start="translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="translate-x-full" x-trap.inert.noscroll="drawer">
                <div class="flex h-[72px] items-center justify-between border-b border-line px-5">
                    <x-ui.logo :href="route('home')" size="sm" />
                    <button type="button" class="icon-btn" x-on:click="drawer = false" aria-label="Close menu"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                </div>
                <nav class="flex-1 overflow-y-auto p-4" aria-label="Mobile">
                    <a href="{{ route('explore') }}" class="side-link" @if (request()->routeIs('explore')) aria-current="page" @endif><x-lucide-compass class="size-5" aria-hidden="true" /> Explore</a>
                    <a href="{{ route('projects.index') }}" class="side-link" @if (request()->routeIs('projects.*')) aria-current="page" @endif><x-lucide-box class="size-5" aria-hidden="true" /> Projects</a>
                    <a href="{{ route('artists.index') }}" class="side-link" @if (request()->routeIs('artists.*')) aria-current="page" @endif><x-lucide-users class="size-5" aria-hidden="true" /> Artists</a>
                    <a href="{{ route('commissions.index') }}" class="side-link" @if (request()->routeIs('commissions.*')) aria-current="page" @endif><x-lucide-palette class="size-5" aria-hidden="true" /> Commissions</a>
                    <p class="eyebrow mb-2 mt-6 px-3 !text-[11px]">Categories</p>
                    @foreach ($navCategories as $category)
                        <a href="{{ route('explore', ['category' => $category->slug]) }}" class="side-link !py-2 !text-sm">
                            <x-dynamic-component :component="'lucide-'.$category->icon" class="size-4" aria-hidden="true" /> {{ $category->name }}
                        </a>
                    @endforeach
                </nav>
                <div class="grid gap-2 border-t border-line p-4">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary">Go to dashboard</a>
                    @else
                        <x-sk.button :href="route('register')" block>Sign Up</x-sk.button>
                        <a href="{{ route('login') }}" class="btn btn-outline">Sign In</a>
                    @endauth
                </div>
            </div>
        </div>

        <main id="main" class="flex-1">
            {{ $slot }}
        </main>

        <x-partials.site-footer />
    </div>
</x-layouts.base>
