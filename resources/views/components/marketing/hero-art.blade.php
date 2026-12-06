@props(['id' => 'hero-art'])

{{--
    Decorative hero geometry: soft diagonal slabs, thin arcs and sparkles (light-mode echo of the
    reference). Purely decorative: aria-hidden, pointer-events none, sits behind the content.
--}}
<div {{ $attributes->class('decor absolute inset-0 -z-10 overflow-hidden') }} aria-hidden="true">
    <svg class="absolute -right-[30%] top-0 h-full w-[150%] opacity-45 animate-fade-up sm:-right-[12%] sm:w-[105%] sm:opacity-70 lg:-right-[2%] lg:w-[66%] lg:opacity-100"
        viewBox="0 0 720 560" preserveAspectRatio="xMidYMid slice" fill="none" focusable="false">
        <defs>
            <linearGradient id="{{ $id }}-band" x1="-420" y1="0" x2="360" y2="0" gradientUnits="userSpaceOnUse">
                <stop stop-color="#C4B5FD" stop-opacity="0" />
                <stop offset=".55" stop-color="#A78BFA" stop-opacity=".55" />
                <stop offset="1" stop-color="#7C3AED" stop-opacity=".9" />
            </linearGradient>
            <linearGradient id="{{ $id }}-band-soft" x1="-420" y1="0" x2="380" y2="0" gradientUnits="userSpaceOnUse">
                <stop stop-color="#DDD6FE" stop-opacity="0" />
                <stop offset=".6" stop-color="#C4B5FD" stop-opacity=".55" />
                <stop offset="1" stop-color="#A78BFA" stop-opacity=".7" />
            </linearGradient>
            <linearGradient id="{{ $id }}-glass" x1="-60" y1="-40" x2="320" y2="120" gradientUnits="userSpaceOnUse">
                <stop stop-color="#FFFFFF" stop-opacity=".85" />
                <stop offset="1" stop-color="#EDE9FE" stop-opacity=".55" />
            </linearGradient>
            <linearGradient id="{{ $id }}-glass-edge" x1="-60" y1="-40" x2="320" y2="120" gradientUnits="userSpaceOnUse">
                <stop stop-color="#8B5CF6" stop-opacity=".55" />
                <stop offset="1" stop-color="#C4B5FD" stop-opacity=".2" />
            </linearGradient>
            <linearGradient id="{{ $id }}-star" x1="0" y1="-46" x2="0" y2="46" gradientUnits="userSpaceOnUse">
                <stop stop-color="#A78BFA" />
                <stop offset="1" stop-color="#6D28D9" />
            </linearGradient>
            <radialGradient id="{{ $id }}-glow" cx="0" cy="0" r="1" gradientUnits="userSpaceOnUse" gradientTransform="translate(470 118) scale(120)">
                <stop stop-color="#DDD6FE" stop-opacity=".9" />
                <stop offset="1" stop-color="#DDD6FE" stop-opacity="0" />
            </radialGradient>
        </defs>

        {{-- Thin arcs --}}
        <circle cx="610" cy="560" r="390" stroke="#C4B5FD" stroke-width="1.2" opacity=".75" />
        <circle cx="610" cy="560" r="300" stroke="#DDD6FE" stroke-width="1" opacity=".8" />
        <path d="M120 520C210 330 380 220 600 200" stroke="#A78BFA" stroke-width="1.1" stroke-dasharray="2 7" stroke-linecap="round" opacity=".7" />

        {{-- Diagonal slabs --}}
        <g transform="translate(390 300) rotate(-34)">
            <rect x="-430" y="-190" width="780" height="26" rx="10" fill="url(#{{ $id }}-band-soft)" transform="skewX(-28)" />
            <rect x="-380" y="-128" width="760" height="58" rx="14" fill="url(#{{ $id }}-band)" transform="skewX(-28)" />
            <rect x="-60" y="-34" width="380" height="118" rx="26" fill="url(#{{ $id }}-glass)" stroke="url(#{{ $id }}-glass-edge)" stroke-width="1.4" transform="skewX(-28)" />
            <rect x="-420" y="110" width="720" height="40" rx="12" fill="url(#{{ $id }}-band)" opacity=".75" transform="skewX(-28)" />
            <rect x="-300" y="176" width="640" height="18" rx="8" fill="url(#{{ $id }}-band-soft)" transform="skewX(-28)" />
        </g>

        {{-- Sparkle + small stars --}}
        <circle cx="470" cy="118" r="120" fill="url(#{{ $id }}-glow)" />
        <path transform="translate(470 118)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="url(#{{ $id }}-star)" />
        <path transform="translate(612 236) scale(.32)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="#8B5CF6" opacity=".8" />
        <path transform="translate(330 64) scale(.22)" d="M0-46C3.2-11 6.5-7 38 0 6.5 7 3.2 11 0 46-3.2 11-6.5 7-38 0-6.5-7-3.2-11 0-46Z" fill="#A78BFA" />
        <circle cx="560" cy="70" r="2.6" fill="#A78BFA" />
        <circle cx="664" cy="150" r="2" fill="#C4B5FD" />
        <circle cx="400" cy="200" r="1.8" fill="#A78BFA" opacity=".8" />
        <circle cx="690" cy="330" r="2.4" fill="#A78BFA" opacity=".7" />
        <circle cx="250" cy="130" r="1.6" fill="#C4B5FD" />
    </svg>
</div>
