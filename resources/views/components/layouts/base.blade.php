@props(['title' => null, 'description' => null, 'bodyClass' => '', 'themeLock' => null])

@php
    $brand = config('demoverse.brand');
    $pageTitle = $title ? $title.' · '.$brand : $brand.' — '.config('demoverse.tagline');
    $statusMessages = [
        'verification-link-sent' => 'A new verification link has been sent to your email.',
        'profile-information-updated' => 'Account details updated.',
        'password-updated' => 'Password updated.',
        'two-factor-authentication-enabled' => 'Scan the QR code to finish enabling two-factor authentication.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is on.',
        'two-factor-authentication-disabled' => 'Two-factor authentication turned off.',
        'recovery-codes-generated' => 'New recovery codes generated.',
    ];
    $status = session('status');
    $flashSuccess = session('success') ?? ($status ? ($statusMessages[$status] ?? $status) : null);
    $flashError = session('error');
    // Light is the default theme. Members' choice lives on their account; guests keep theirs in this browser.
    $accountTheme = auth()->user()?->settings?->theme?->value;
    $serverTheme = $accountTheme ?? 'light';
    // Pages with a fixed art direction (the marketing landing page) can lock the theme.
    if ($themeLock !== null) {
        $serverTheme = $themeLock;
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dv-reduce-motion' => auth()->user()?->settings?->reduce_motion, 'dark' => $serverTheme === 'dark']) data-theme="{{ $serverTheme }}" @if ($themeLock) data-theme-lock="{{ $themeLock }}" @elseif ($accountTheme) data-theme-source="account" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="{{ $serverTheme === 'dark' ? 'dark' : 'light' }}">
    <script>
        {{-- Applies the light / dark / system theme before the first paint, so pages never flash the wrong theme. --}}
        (function () {
            var root = document.documentElement, preference = root.dataset.theme || 'light';
            if (root.dataset.themeLock) return;
            if (!root.dataset.themeSource) {
                try { preference = localStorage.getItem('dv.theme') || preference; } catch (e) {}
            }
            if (['light', 'dark', 'system'].indexOf(preference) === -1) preference = 'light';
            var dark = preference === 'dark' || (preference === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
            root.dataset.theme = preference;
            root.classList.toggle('dark', dark);
            root.style.colorScheme = dark ? 'dark' : 'light';
            document.querySelector('meta[name="color-scheme"]').setAttribute('content', dark ? 'dark' : 'light');
        })();
    </script>
    <meta name="theme-color" content="#8b5cf6">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description ?? 'A creative hub for animators, game developers, and digital artists to share projects, find teammates, and showcase their work.' }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:site_name" content="{{ $brand }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{ $head ?? '' }}
</head>
<body class="min-h-dvh bg-canvas font-sans text-ink antialiased {{ $bodyClass }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[70] focus:rounded-xl focus:bg-white focus:px-4 focus:py-2 focus:font-semibold focus:text-brand-700 focus:shadow-lift">
        Skip to content
    </a>

    <div class="dv-page">
        {{ $slot }}
    </div>

    {{-- Success / info feedback: the original Sakuga toast (role="status"). --}}
    <sakuga-toast id="dv-toast" class="dv-toast" duration="3.4"></sakuga-toast>

    {{-- Failure feedback: a calm alert. Sakuga's toast always plays a success check, so it is never used for errors. --}}
    <div id="dv-error-toast" role="alert" aria-live="assertive" hidden
        class="fixed inset-x-4 top-4 z-[65] mx-auto flex max-w-md items-start gap-3 rounded-2xl border border-red-200 bg-white p-4 shadow-lift animate-pop-in data-[tone=info]:border-brand-200 sm:left-auto sm:right-6 sm:top-6 sm:mx-0">
        <span class="mt-0.5 grid size-7 shrink-0 place-items-center rounded-full bg-red-50 text-danger-ink">
            <x-lucide-triangle-alert class="size-4" aria-hidden="true" />
        </span>
        <p data-message class="min-w-0 flex-1 text-[14.5px] font-medium leading-snug text-ink"></p>
        <button type="button" data-dismiss-error-toast class="icon-btn -m-1.5 size-8" aria-label="Dismiss">
            <x-lucide-x class="size-4" aria-hidden="true" />
        </button>
    </div>

    {{-- Shared confirmation dialog (resources/js/sakuga-bridge.js → confirmDialog). --}}
    <dialog id="dv-confirm" class="m-auto w-[min(440px,calc(100vw-32px))] rounded-[var(--radius-modal)] border border-line bg-white p-0 shadow-lift backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]">
        <form method="dialog" class="p-6">
            <div class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-red-50 text-danger-ink">
                    <x-lucide-triangle-alert class="size-5" aria-hidden="true" />
                </span>
                <div class="min-w-0">
                    <h2 data-title class="font-display text-lg font-bold text-ink"></h2>
                    <p data-body class="mt-1.5 text-[15px] leading-relaxed text-ink-2"></p>
                </div>
            </div>
            <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button value="cancel" class="btn btn-outline" autofocus>Cancel</button>
                <button type="button" data-confirm class="btn btn-danger">Confirm</button>
            </div>
        </form>
    </dialog>

    <div id="dv-flash" hidden data-success="{{ $flashSuccess }}" data-error="{{ $flashError }}"></div>

    {{-- Original Sakuga VFX component files, loaded as plain classic scripts (never type="module"),
         only for the components this page rendered. See App\Support\Sakuga. --}}
    @foreach (app(\App\Support\Sakuga::class)->scripts() as $src)
        <script src="{{ $src }}"></script>
    @endforeach
</body>
</html>
