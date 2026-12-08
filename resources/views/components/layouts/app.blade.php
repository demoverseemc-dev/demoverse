@props(['title' => null, 'description' => null, 'wide' => false])

{{--
    Product shell (reference image 1): collapsible sidebar, top bar with search / notifications / account,
    mobile drawer + bottom navigation. Used by discovery pages (guests too) and the signed-in area.
--}}
@php
    $user = auth()->user();
    $unreadMessages = $user ? \App\Models\Conversation::unreadCountFor($user) : 0;
    $unreadNotifications = $user ? $user->unreadNotifications()->count() : 0;

    $primary = [
        ['route' => $user ? 'dashboard' : 'home', 'label' => 'Home', 'icon' => 'house', 'active' => $user ? ['dashboard'] : ['home']],
        ['route' => 'explore', 'label' => 'Explore', 'icon' => 'compass', 'active' => ['explore']],
        ['route' => 'projects.index', 'label' => 'Projects', 'icon' => 'box', 'active' => ['projects.index', 'projects.show']],
        ['route' => 'artists.index', 'label' => 'Artists', 'icon' => 'users', 'active' => ['artists.*', 'portfolio.show']],
        ['route' => 'commissions.index', 'label' => 'Commissions', 'icon' => 'palette', 'active' => ['commissions.index', 'commissions.show']],
    ];
    if ($user) {
        $primary[] = ['route' => 'messages.index', 'label' => 'Messages', 'icon' => 'mail', 'active' => ['messages.*'], 'badge' => $unreadMessages];
        $primary[] = ['route' => 'notifications.index', 'label' => 'Notifications', 'icon' => 'bell', 'active' => ['notifications.*'], 'badge' => $unreadNotifications];
        $primary[] = ['route' => 'settings.edit', 'label' => 'Settings', 'icon' => 'settings', 'active' => ['settings.*']];
    }
    $studio = $user ? [
        ['route' => 'projects.mine', 'label' => 'My Projects', 'icon' => 'folder-kanban', 'active' => ['projects.mine', 'projects.create', 'projects.edit', 'projects.manage']],
        ['route' => 'commissions.manage', 'label' => 'My Commissions', 'icon' => 'briefcase', 'active' => ['commissions.manage', 'commissions.create', 'commissions.edit', 'commission-requests.*']],
        ['route' => 'saved.index', 'label' => 'Saved', 'icon' => 'bookmark', 'active' => ['saved.*']],
        ['route' => 'analytics.index', 'label' => 'Analytics', 'icon' => 'chart-column', 'active' => ['analytics.*']],
        ['route' => 'premium.show', 'label' => 'Premium', 'icon' => 'gem', 'active' => ['premium.*']],
    ] : [];
    if ($user?->isAdmin()) {
        $studio[] = ['route' => 'admin.premium.index', 'label' => 'Admin', 'icon' => 'shield-user', 'active' => ['admin.*']];
    }
    $entitlements = $user ? \App\Support\Entitlements::for($user) : null;
    $isActive = fn (array $patterns) => request()->routeIs(...$patterns);
    $collapsedDefault = (bool) $user?->settings?->sidebar_collapsed;

    // Pages outside this shell (landing, auth, public). They do not opt into page transitions, so a transition
    // started from here would be aborted on arrival and Chrome reports that as an uncaught error on their side.
    $pathOf = fn (string $name, array $parameters = []): string => parse_url(route($name, $parameters), PHP_URL_PATH) ?: '/';
    $outsideShell = [
        'exact' => array_map($pathOf, ['home', 'about', 'contact', 'faq', 'privacy', 'terms', 'login', 'register', 'password.request', 'password.confirm', 'two-factor.login', 'verification.notice']),
        'prefix' => [
            \Illuminate\Support\Str::beforeLast($pathOf('password.reset', ['token' => 'token']), '/').'/',
            \Illuminate\Support\Str::beforeLast($pathOf('verification.notice'), '/').'/verify/',
        ],
    ];
@endphp

<x-layouts.base :title="$title" :description="$description">
    <x-slot:head>
        {{-- The two Latin font files every page uses. Without the preload each navigation painted headings in a
             fallback font first, then swapped (text re-wrapped and the content below jumped). --}}
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ \Illuminate\Support\Facades\Vite::asset('node_modules/@fontsource-variable/inter/files/inter-latin-wght-normal.woff2') }}">
        <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ \Illuminate\Support\Facades\Vite::asset('node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2') }}">
        {{-- Applies the remembered sidebar state before the first paint, so the shell never renders in the wrong
             width and snaps once Alpine starts (that snap moved every page's content sideways on each navigation). --}}
        <script>
            (function () {
                var collapsed = {{ $collapsedDefault ? 'true' : 'false' }};
                try { var stored = localStorage.getItem('dv.sidebar'); if (stored !== null) { collapsed = stored === '1'; } } catch (e) {}
                if (collapsed) { document.documentElement.classList.add('dv-sidebar-collapsed'); }
                // Sakuga radio/tabs build themselves from their <option>s at DOMContentLoaded; their reserved
                // size (resources/css/app.css → "Sakuga elements before…") holds until then. Same task, no frame between.
                document.addEventListener('DOMContentLoaded', function () { document.documentElement.classList.add('dv-sk-ready'); }, { once: true });
            })();
        </script>
        {{-- Signed-in shell only: a short content-only cross-fade between pages (resources/css/app.css → "App shell").
             Pages without this rule (landing, auth, public) never take part in it. --}}
        @unless ($user?->settings?->reduce_motion)
            <style>
                @media (prefers-reduced-motion: no-preference) {
                    @view-transition { navigation: auto; }
                }
            </style>
            <script>
                (function () {
                    var outside = {{ \Illuminate\Support\Js::from($outsideShell) }};
                    addEventListener('pageswap', function (event) {
                        var transition = event.viewTransition;
                        if (!transition) { return; }
                        transition.ready.catch(function () {});
                        var entry = event.activation && event.activation.entry;
                        var path = entry && entry.url ? new URL(entry.url).pathname : null;
                        var leavesShell = path === null || outside.exact.indexOf(path) !== -1 || outside.prefix.some(function (prefix) { return path.indexOf(prefix) === 0; });
                        if (leavesShell) { transition.skipTransition(); }
                    });
                })();
            </script>
        @endunless
    </x-slot:head>
    <div
        x-data="{
            drawer: false,
            collapsed: document.documentElement.classList.contains('dv-sidebar-collapsed'),
            toggle() {
                this.collapsed = !this.collapsed;
                document.documentElement.classList.toggle('dv-sidebar-collapsed', this.collapsed);
                try { localStorage.setItem('dv.sidebar', this.collapsed ? '1' : '0'); } catch {}
            },
        }"
        x-on:keydown.escape.window="drawer = false"
        class="dv-app min-h-dvh lg:flex"
    >
        {{-- Desktop sidebar. Its collapsed look is pure CSS (the sidebar-collapsed: variant keyed on <html>),
             so the server-rendered markup is already correct on the first frame. --}}
        <aside class="dv-shell-sidebar sticky top-0 hidden h-dvh w-[260px] shrink-0 flex-col border-r border-line bg-white transition-[width] duration-300 lg:flex sidebar-collapsed:w-[84px]" aria-label="Sidebar">
            <div class="flex h-[76px] items-center px-5 sidebar-collapsed:justify-center sidebar-collapsed:!px-0">
                <span class="contents sidebar-collapsed:hidden"><x-ui.logo :href="$user ? route('dashboard') : route('home')" /></span>
                <span class="hidden sidebar-collapsed:contents"><x-ui.logo :href="$user ? route('dashboard') : route('home')" compact /></span>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 pb-4" aria-label="Primary">
                <ul class="space-y-1">
                    @foreach ($primary as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" class="side-link sidebar-collapsed:justify-center sidebar-collapsed:!px-0"
                                @if ($isActive($item['active'])) aria-current="page" @endif
                                :title="collapsed ? @js($item['label']) : null">
                                <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1 sidebar-collapsed:hidden">{{ $item['label'] }}</span>
                                @if (! empty($item['badge']))
                                    <span class="grid min-w-5 place-items-center rounded-full bg-brand-600 px-1.5 text-[11px] font-bold leading-5 text-white sidebar-collapsed:absolute sidebar-collapsed:-mt-5 sidebar-collapsed:ml-6">
                                        {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}<span class="sr-only"> unread</span>
                                    </span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if ($studio)
                    <p class="eyebrow mb-2 mt-7 px-3 !text-[11px] sidebar-collapsed:hidden">Your studio</p>
                    <div class="mx-3 my-5 hidden h-px bg-line sidebar-collapsed:block"></div>
                    <ul class="space-y-1">
                        @foreach ($studio as $item)
                            <li>
                                <a href="{{ route($item['route']) }}" class="side-link sidebar-collapsed:justify-center sidebar-collapsed:!px-0"
                                    @if ($isActive($item['active'])) aria-current="page" @endif
                                    :title="collapsed ? @js($item['label']) : null">
                                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5 shrink-0" aria-hidden="true" />
                                    <span class="sidebar-collapsed:hidden">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </nav>

            <div class="border-t border-line p-3">
                @guest
                    <div class="relative mb-3 rounded-2xl bg-gradient-to-br from-brand-50 to-brand-100 p-4 text-center ring-1 ring-brand-100 sidebar-collapsed:hidden">
                        <x-lucide-sparkle class="mx-auto mb-2 size-6 text-brand-600" aria-hidden="true" />
                        <p class="font-display text-sm font-bold text-ink">Join the {{ config('demoverse.brand') }} Community</p>
                        <p class="mt-1 text-xs text-ink-2">Connect. Collaborate. Grow.</p>
                        <x-sk.button :href="route('register')" size="sm" class="mt-3">Sign Up</x-sk.button>
                    </div>
                    <a href="{{ route('login') }}" class="side-link sidebar-collapsed:justify-center sidebar-collapsed:!px-0" title="Sign in">
                        <x-lucide-log-in class="size-5 shrink-0" aria-hidden="true" /><span class="sidebar-collapsed:hidden">Sign In</span>
                    </a>
                @else
                    <div class="mb-3 rounded-2xl bg-gradient-to-br from-brand-50 to-brand-100 p-4 ring-1 ring-brand-100 sidebar-collapsed:hidden">
                        <p class="font-display text-sm font-bold text-ink">Start something new</p>
                        <p class="mt-1 text-xs text-ink-2">Share a project and find your team.</p>
                        <x-sk.button :href="route('projects.create')" size="sm" class="mt-3">Create Project</x-sk.button>
                    </div>
                    <div x-data="{ open: false }" x-on:click.outside="open = false" x-on:keydown.escape="open = false" class="relative">
                        <button type="button" x-on:click="open = !open" :aria-expanded="open" aria-haspopup="menu"
                            class="flex w-full items-center gap-3 rounded-xl p-2 text-left hover:bg-surface-2 sidebar-collapsed:justify-center">
                            <x-ui.avatar :user="$user" size="sm" eager />
                            <span class="min-w-0 flex-1 sidebar-collapsed:hidden">
                                <span class="block truncate text-sm font-semibold text-ink">{{ $user->name }}</span>
                                <span class="block truncate text-xs text-ink-2">{{ '@'.$user->username }}</span>
                            </span>
                            <x-lucide-chevron-down class="size-4 text-ink-3 sidebar-collapsed:hidden" aria-hidden="true" />
                        </button>
                        <div x-show="open" x-cloak x-transition.origin.bottom role="menu" class="absolute bottom-full left-0 z-50 mb-2 w-56 rounded-2xl border border-line bg-white p-1.5 shadow-lift">
                            <a role="menuitem" href="{{ $user->profileUrl() }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium hover:bg-brand-50"><x-lucide-user class="size-4 text-ink-2" aria-hidden="true" /> My Profile</a>
                            <a role="menuitem" href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium hover:bg-brand-50"><x-lucide-pencil class="size-4 text-ink-2" aria-hidden="true" /> Edit Profile</a>
                            <a role="menuitem" href="{{ route('settings.edit') }}" class="flex items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium hover:bg-brand-50"><x-lucide-settings class="size-4 text-ink-2" aria-hidden="true" /> Settings</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button role="menuitem" type="submit" class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-danger-ink hover:bg-red-50"><x-lucide-log-out class="size-4" aria-hidden="true" /> Log out</button>
                            </form>
                        </div>
                    </div>
                @endguest
                <button type="button" x-on:click="toggle()" class="side-link mt-1 w-full sidebar-collapsed:justify-center sidebar-collapsed:!px-0" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :aria-expanded="!collapsed">
                    <x-lucide-panel-left-close class="size-5 shrink-0 sidebar-collapsed:hidden" aria-hidden="true" />
                    <x-lucide-panel-left-open class="hidden size-5 shrink-0 sidebar-collapsed:block" aria-hidden="true" />
                    <span class="text-sm sidebar-collapsed:hidden">Collapse</span>
                </button>
            </div>
        </aside>

        {{-- Mobile / tablet drawer --}}
        <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden" role="dialog" aria-modal="true" aria-label="Navigation">
            <div class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]" x-show="drawer" x-transition.opacity x-on:click="drawer = false"></div>
            <div class="absolute inset-y-0 left-0 flex w-[min(300px,86vw)] flex-col bg-white shadow-lift" x-show="drawer"
                x-transition:enter="transition duration-200" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-150" x-transition:leave-end="-translate-x-full"
                x-trap.inert.noscroll="drawer">
                <div class="flex h-16 items-center justify-between border-b border-line px-4">
                    <x-ui.logo :href="$user ? route('dashboard') : route('home')" size="sm" />
                    <button type="button" class="icon-btn" x-on:click="drawer = false" aria-label="Close navigation"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                </div>
                <nav class="flex-1 overflow-y-auto p-3" aria-label="Primary mobile">
                    @foreach (array_merge($primary, $studio) as $item)
                        <a href="{{ route($item['route']) }}" class="side-link" @if ($isActive($item['active'])) aria-current="page" @endif>
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-5" aria-hidden="true" />
                            <span class="flex-1">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="rounded-full bg-brand-600 px-1.5 text-[11px] font-bold leading-5 text-white">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>
                <div class="border-t border-line p-3">
                    @auth
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="side-link w-full text-danger-ink"><x-lucide-log-out class="size-5" aria-hidden="true" /> Log out</button>
                        </form>
                    @else
                        <div class="grid gap-2">
                            <x-sk.button :href="route('register')" block>Sign Up</x-sk.button>
                            <a href="{{ route('login') }}" class="btn btn-outline">Sign In</a>
                        </div>
                    @endauth
                </div>
            </div>
        </div>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Top bar --}}
            <header class="dv-shell-topbar sticky top-0 z-30 border-b border-line bg-white/90 backdrop-blur supports-[backdrop-filter]:bg-white/80">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:h-[76px] lg:px-8">
                    <button type="button" class="icon-btn -ml-2 lg:hidden" x-on:click="drawer = true" aria-label="Open navigation" :aria-expanded="drawer">
                        <x-lucide-menu class="size-5" aria-hidden="true" />
                    </button>
                    <x-ui.logo :href="$user ? route('dashboard') : route('home')" size="sm" class="lg:hidden" />

                    <form action="{{ route('explore') }}" method="GET" role="search" class="relative ml-auto hidden max-w-xl flex-1 md:block lg:ml-0">
                        <x-lucide-search class="pointer-events-none absolute left-3.5 top-1/2 z-10 size-[18px] -translate-y-1/2 text-ink-3" aria-hidden="true" />
                        <x-sk.input name="q" type="search" label="Search artists, projects and commissions" placeholder="Search artists, projects…" :value="is_string(request('q')) ? request('q') : ''" hide-label input-class="sk-search" class="[&_.field-error]:hidden" />
                    </form>

                    <div class="ml-auto flex items-center gap-1.5 md:ml-4">
                        <a href="{{ route('explore') }}" class="icon-btn md:hidden" aria-label="Search"><x-lucide-search class="size-5" aria-hidden="true" /></a>
                        <x-ui.theme-switch />
                        @auth
                            <x-partials.notification-bell :count="$unreadNotifications" />
                            <a href="{{ $user->profileUrl() }}" class="ml-1 hidden items-center gap-2 rounded-full p-1 pr-2 hover:bg-surface-2 sm:flex" aria-label="Your profile">
                                <x-ui.avatar :user="$user" size="sm" eager />
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ghost btn-sm hidden sm:inline-flex">Sign In</a>
                            <x-sk.button :href="route('register')" size="sm">Sign Up</x-sk.button>
                        @endauth
                    </div>
                </div>
            </header>

            {{-- Every page shares one content column: anchored to the sidebar (left edge never moves between
                 pages or screen sizes, and lines up with the top-bar search) while using the available width. --}}
            <main id="main" @class(['dv-shell-main flex-1 pb-28 lg:pb-12', 'px-4 py-6 sm:px-6 lg:px-8 lg:py-8' => ! $wide])>
                <div class="w-full">
                    {{ $slot }}
                </div>
            </main>
        </div>

        {{-- Mobile bottom navigation --}}
        <nav class="dv-shell-bottomnav fixed inset-x-0 bottom-0 z-40 border-t border-line bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden" aria-label="Quick">
            <ul class="mx-auto flex h-[68px] max-w-md items-center justify-around px-2">
                @php
                    $bottom = $user
                        ? [
                            ['route' => 'dashboard', 'label' => 'Home', 'icon' => 'house', 'active' => ['dashboard']],
                            ['route' => 'explore', 'label' => 'Explore', 'icon' => 'compass', 'active' => ['explore', 'projects.index', 'artists.index', 'commissions.index']],
                            ['route' => 'projects.create', 'label' => 'Create', 'icon' => 'plus', 'active' => ['projects.create'], 'fab' => true],
                            ['route' => 'messages.index', 'label' => 'Messages', 'icon' => 'mail', 'active' => ['messages.*'], 'badge' => $unreadMessages],
                            ['route' => 'profile.show', 'label' => 'Profile', 'icon' => 'user', 'active' => ['profile.*']],
                        ]
                        : [
                            ['route' => 'home', 'label' => 'Home', 'icon' => 'house', 'active' => ['home']],
                            ['route' => 'explore', 'label' => 'Explore', 'icon' => 'compass', 'active' => ['explore']],
                            ['route' => 'artists.index', 'label' => 'Artists', 'icon' => 'users', 'active' => ['artists.*']],
                            ['route' => 'login', 'label' => 'Sign In', 'icon' => 'log-in', 'active' => ['login']],
                        ];
                @endphp
                @foreach ($bottom as $item)
                    <li>
                        @if (! empty($item['fab']))
                            <a href="{{ route($item['route']) }}" class="-mt-6 grid size-14 place-items-center rounded-full bg-brand-600 text-white shadow-lift ring-4 ring-white" aria-label="Create project">
                                <x-lucide-plus class="size-6" aria-hidden="true" />
                            </a>
                        @else
                            <a href="{{ route($item['route']) }}" @class(['relative flex flex-col items-center gap-1 rounded-xl px-3 py-1.5 text-[11px] font-semibold', 'text-brand-700' => $isActive($item['active']), 'text-ink-2' => ! $isActive($item['active'])])
                                @if ($isActive($item['active'])) aria-current="page" @endif>
                                <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[22px]" aria-hidden="true" />
                                {{ $item['label'] }}
                                @if (! empty($item['badge']))
                                    <span class="absolute right-1.5 top-0 rounded-full bg-brand-600 px-1 text-[10px] leading-4 text-white">{{ $item['badge'] }}<span class="sr-only"> unread</span></span>
                                @endif
                            </a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($entitlements)
            {{-- Plan limits mirrored for friendlier client-side checks; the server enforces every one of them. --}}
            <script>window.DV_PLAN = @js($entitlements->toClient());</script>
            <x-premium.upgrade-dialog :entitlements="$entitlements" />
        @endif
    </div>
</x-layouts.base>
