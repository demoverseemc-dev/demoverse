@php
    $nav = [
        'profile' => ['label' => 'Profile', 'icon' => 'user-round'],
        'profile-style' => ['label' => 'Profile style', 'icon' => 'palette'],
        'account' => ['label' => 'Account', 'icon' => 'mail'],
        'premium' => ['label' => 'Premium', 'icon' => 'gem'],
        'verification' => ['label' => 'Verification', 'icon' => 'badge-check'],
        'privacy' => ['label' => 'Privacy', 'icon' => 'shield'],
        'notifications' => ['label' => 'Notifications', 'icon' => 'bell'],
        'appearance' => ['label' => 'Appearance', 'icon' => 'sun-medium'],
        'security' => ['label' => 'Security', 'icon' => 'key-round'],
    ];
@endphp

<x-layouts.app title="Settings">
    <div
        x-data="{
            active: 'profile',
            init() {
                const hash = window.location.hash.slice(1);
                if (hash && document.getElementById(hash)) this.active = hash;
                this.$watch('active', (value) => this.reveal(value));
                if (! ('IntersectionObserver' in window)) return;
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => { if (entry.isIntersecting) this.active = entry.target.id; });
                }, { rootMargin: '-30% 0px -60% 0px' });
                this.$root.querySelectorAll('[data-settings-section]').forEach((section) => observer.observe(section));
            },
            {{-- Keep the active pill visible inside the phone's horizontal bar (scrolls the bar only, never the page). --}}
            reveal(value) {
                const track = this.$refs.pills;
                const pill = track?.querySelector(`[data-pill='${value}']`);
                if (! track || ! pill || track.scrollWidth <= track.clientWidth) return;
                track.scrollTo({ left: pill.offsetLeft - (track.clientWidth - pill.offsetWidth) / 2, behavior: 'smooth' });
            },
        }"
    >
        <header class="mb-6 md:mb-8">
            <p class="eyebrow !text-brand-700">Your account</p>
            <h1 class="mt-2 font-display text-[1.9rem] font-extrabold leading-tight tracking-tight text-ink sm:text-[2.25rem]">Settings</h1>
            <p class="mt-1.5 max-w-2xl text-[15px] text-ink-2">Manage your profile, Premium, privacy, notifications and account security.</p>
        </header>

        {{-- Phones: compact sticky pill bar (scrolls horizontally inside itself). --}}
        <nav aria-label="Settings sections" class="sticky top-16 z-20 -mx-4 mb-6 border-b border-line bg-canvas/95 px-4 py-2.5 backdrop-blur supports-[backdrop-filter]:bg-canvas/80 sm:-mx-6 sm:px-6 md:hidden">
            <ul x-ref="pills" class="flex gap-2 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                @foreach ($nav as $anchor => $item)
                    <li class="shrink-0">
                        <a href="#{{ $anchor }}" data-pill="{{ $anchor }}" x-on:click="active = @js($anchor)"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3.5 py-1.5 text-[13px] font-semibold transition-colors"
                            :class="active === @js($anchor) ? 'border-brand-300 bg-brand-100 text-brand-800' : 'border-line bg-white text-ink-2 hover:border-brand-200 hover:text-ink'"
                            :aria-current="active === @js($anchor) ? 'location' : null">
                            <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-3.5 shrink-0" aria-hidden="true" />
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="grid gap-8 md:grid-cols-[200px_minmax(0,1fr)] md:gap-8 xl:grid-cols-[216px_minmax(0,1fr)] xl:gap-10">
            {{-- Tablet & desktop: compact sticky navigation card. --}}
            <nav aria-label="Settings sections" class="hidden md:sticky md:top-24 md:block md:self-start">
                <div class="card p-2">
                    <p class="px-3 pb-1.5 pt-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-ink-2">Settings</p>
                    <ul class="space-y-0.5">
                        @foreach ($nav as $anchor => $item)
                            <li>
                                <a href="#{{ $anchor }}" x-on:click="active = @js($anchor)"
                                    class="group flex items-center gap-2.5 rounded-xl px-3 py-2 text-[14px] font-semibold transition-colors"
                                    :class="active === @js($anchor) ? 'bg-brand-100 text-brand-700' : 'text-ink-2 hover:bg-surface-2 hover:text-ink'"
                                    :aria-current="active === @js($anchor) ? 'location' : null">
                                    <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-4 shrink-0" aria-hidden="true" />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    <span class="size-1.5 rounded-full bg-brand-500 transition-opacity" :class="active === @js($anchor) ? 'opacity-100' : 'opacity-0'" aria-hidden="true"></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </nav>

            <div class="min-w-0 space-y-6 md:space-y-8">
                @include('settings.partials.profile')
                @include('settings.partials.profile-style')
                @include('settings.partials.account')
                @include('settings.partials.premium')
                @include('settings.partials.verification')
                @include('settings.partials.privacy')
                @include('settings.partials.notifications')
                @include('settings.partials.appearance')
                @include('settings.partials.security')
            </div>
        </div>
    </div>
</x-layouts.app>
