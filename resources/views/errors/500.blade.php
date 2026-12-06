{{--
    Standalone error page: no database, session, auth or component that could query.
    It must render even when the application itself is failing.
--}}
@php
    $brand = config('demoverse.brand', 'DEMOVERSE');
    try {
        $viteTags = app(\Illuminate\Foundation\Vite::class)(['resources/css/app.css']);
    } catch (\Throwable) {
        $viteTags = '';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light">
    <meta name="robots" content="noindex">
    <title>Something went wrong · {{ $brand }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    {!! $viteTags !!}
    <style>
        body { margin: 0; min-height: 100dvh; background: #fafaff; color: #181525; font-family: 'Inter Variable', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif; }
    </style>
</head>
<body class="min-h-dvh bg-canvas font-sans text-ink antialiased">
    <main class="hero-surface relative flex min-h-dvh items-center overflow-hidden">
        <svg class="decor absolute -right-24 top-0 h-full w-[min(760px,110vw)] opacity-50 sm:opacity-90" viewBox="0 0 520 420" preserveAspectRatio="xMidYMid slice" fill="none" aria-hidden="true" focusable="false">
            <g transform="translate(300 210) rotate(-34)">
                <rect x="-320" y="-110" width="560" height="40" rx="12" fill="#C4B5FD" fill-opacity=".45" transform="skewX(-28)" />
                <rect x="-260" y="-40" width="520" height="70" rx="18" fill="#FFFFFF" fill-opacity=".7" stroke="#A78BFA" stroke-opacity=".45" transform="skewX(-28)" />
                <rect x="-300" y="60" width="440" height="22" rx="8" fill="#A78BFA" fill-opacity=".45" transform="skewX(-28)" />
            </g>
            <circle cx="500" cy="420" r="280" stroke="#C4B5FD" stroke-width="1.2" opacity=".8" />
            <path transform="translate(380 96) scale(.6)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="#8B5CF6" opacity=".85" />
        </svg>

        <div class="relative mx-auto w-full max-w-[1240px] px-4 py-16 sm:px-6 lg:px-8">
            <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5 rounded-lg">
                <img src="{{ asset('images/brand/demoverse-mark.png') }}" alt="" width="266" height="256" class="h-8 w-auto">
                <span class="font-display text-lg font-extrabold tracking-tight text-ink">{{ $brand }}</span>
            </a>

            <div class="mt-12 max-w-xl animate-fade-up">
                <p class="eyebrow">Error 500</p>
                <p class="mt-5 font-display text-[clamp(4.5rem,3rem+6vw,7.5rem)] font-extrabold leading-none tracking-[-0.05em] text-gradient" aria-hidden="true">500</p>
                <h1 class="mt-3 font-display text-[clamp(1.6rem,1.3rem+1.2vw,2.3rem)] font-extrabold leading-tight tracking-[-0.03em] text-ink">Something went wrong on our side</h1>
                <p class="mt-3 max-w-lg text-[17px] leading-relaxed text-ink-2">An unexpected error stopped this page from loading. It's not you, it's us. Please try again in a moment; if it keeps happening, let us know what you were doing.</p>
                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a href="{{ url('/') }}" class="btn btn-primary">Back to home</a>
                    <a href="{{ url('/contact') }}" class="btn btn-outline">Report the problem</a>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
