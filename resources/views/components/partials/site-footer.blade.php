@php
    $socialIcons = ['discord' => 'message-circle', 'x' => 'at-sign', 'youtube' => 'circle-play', 'instagram' => 'camera'];
    $socialLabels = ['discord' => 'Discord', 'x' => 'X', 'youtube' => 'YouTube', 'instagram' => 'Instagram'];
    $social = array_filter(config('demoverse.social', []));
@endphp

<footer {{ $attributes->class('border-t border-line bg-white') }}>
    <div class="container-dv flex flex-col gap-6 py-8 md:flex-row md:items-center md:justify-between">
        <div class="flex flex-col gap-2">
            <x-ui.logo :href="route('home')" size="sm" />
            <p class="text-sm text-ink-2">{{ config('demoverse.tagline') }}</p>
        </div>
        <nav aria-label="Footer">
            <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm font-medium text-ink-2">
                <li><a href="{{ route('about') }}" class="hover:text-brand-700">About</a></li>
                <li><a href="{{ route('faq') }}" class="hover:text-brand-700">FAQ</a></li>
                <li><a href="{{ route('contact') }}" class="hover:text-brand-700">Contact</a></li>
                <li><a href="{{ route('terms') }}" class="hover:text-brand-700">Terms of Service</a></li>
                <li><a href="{{ route('privacy') }}" class="hover:text-brand-700">Privacy Policy</a></li>
            </ul>
        </nav>
        @if ($social)
            {{-- Only configured destinations are shown (DEMOVERSE_*_URL in .env). --}}
            <ul class="flex items-center gap-1">
                @foreach ($social as $network => $url)
                    <li>
                        <a href="{{ $url }}" class="icon-btn" target="_blank" rel="noopener noreferrer" aria-label="{{ config('demoverse.brand') }} on {{ $socialLabels[$network] ?? $network }}">
                            <x-dynamic-component :component="'lucide-'.($socialIcons[$network] ?? 'link')" class="size-5" aria-hidden="true" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <div class="border-t border-line">
        <p class="container-dv py-4 text-xs text-ink-2">© {{ now()->year }} {{ config('demoverse.brand') }}. All artwork belongs to its creators.</p>
    </div>
</footer>
