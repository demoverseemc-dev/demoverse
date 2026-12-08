@props(['user' => null, 'force' => false, 'interactive' => true])

{{--
    Premium diamond badge, shown beside a member's name while their Premium is active (User::isPremium(),
    which reads premium_expires_at — so the badge disappears by itself when Premium ends). Sits next to the
    staff verified badge; both can show. Focusable so the "Premium" tooltip also opens on tap / keyboard.
    `force` renders it without a user (previews, live-looked-up notification actors); `interactive` = false drops
    the tab stop where the badge sits inside another control (links, buttons).
--}}
@if ($force || $user?->isPremium())
    @php($gradientId = 'dv-gem-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8)))
    <span {{ $attributes->class('dv-premium-badge') }} @if ($interactive) tabindex="0" @endif role="img"
        aria-label="{{ config('demoverse.brand') }} Premium" data-tooltip="{{ config('demoverse.brand') }} Premium">
        <svg viewBox="0 0 24 24" class="dv-premium-gem" aria-hidden="true" focusable="false">
            <defs>
                <linearGradient id="{{ $gradientId }}" x1="3" y1="3" x2="21" y2="21" gradientUnits="userSpaceOnUse">
                    <stop offset="0" stop-color="#a855f7" />
                    <stop offset="0.55" stop-color="#7c3aed" />
                    <stop offset="1" stop-color="#2563eb" />
                </linearGradient>
            </defs>
            <path d="M7.2 3.5h9.6l4.2 5.6L12 20.5 3 9.1z" fill="url(#{{ $gradientId }})" />
            <path d="M3 9.1h18M7.2 3.5 9.4 9.1 12 20.5l2.6-11.4 2.2-5.6M9.4 9.1 12 3.5l2.6 5.6" fill="none" stroke="#fff" stroke-opacity=".55" stroke-width="1" stroke-linejoin="round" />
            <path class="dv-premium-shine" d="M5.5 9.1 8 4.2h2.2L7.9 9.1 11.4 18z" fill="#fff" />
        </svg>
    </span>
@endif
