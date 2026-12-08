@props(['title' => null, 'description' => null, 'sections' => []])

{{--
    Layout used ONLY by the public landing page (pages/home).
    It adds the landing navbar and loads the landing-only animation system (resources/css/landing.css,
    resources/js/landing.js). No other page uses these files, so the dashboard and the rest of the app are untouched.
--}}
{{-- The landing page keeps its light art direction in every theme (its illustration is designed for light). --}}
<x-layouts.base :title="$title" :description="$description" body-class="dv-landing-body" theme-lock="light">
    <x-slot:head>
        {{-- Before first paint: mark JS as available and pick the section from the URL hash, so the right
             section is shown immediately (no flash of all sections or of the wrong one). --}}
        <script>
            (function () {
                var root = document.documentElement;
                var ids = @json(array_keys($sections));
                var hash = (location.hash || '').slice(1);
                root.classList.add('dv-landing-js');
                root.setAttribute('data-section', ids.indexOf(hash) > -1 ? hash : ids[0]);
            })();
        </script>
        @vite(['resources/css/landing.css', 'resources/js/landing.js'])
    </x-slot:head>

    <div class="flex min-h-dvh flex-col" data-landing>
        <x-landing.navbar :sections="$sections" />

        <main id="main" class="flex-1">
            {{ $slot }}
        </main>

        <x-partials.site-footer />

        {{-- Outgoing transition shown before navigating to another route (layered diagonal panels). --}}
        <div class="dv-exit" aria-hidden="true">
            <span class="dv-exit__panel dv-exit__panel--1"></span>
            <span class="dv-exit__panel dv-exit__panel--2"></span>
            <span class="dv-exit__panel dv-exit__panel--3"></span>
        </div>

        <p class="sr-only" aria-live="polite" data-landing-announcer></p>
    </div>
</x-layouts.base>
