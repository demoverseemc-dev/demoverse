@props(['user', 'interactive' => false])

{{--
    Staff verification badge (users.verified_at, set only by admins). Blue for approved creators, gold for
    approved organizations (users.verification_type). Never granted by Premium; both badges can show together.
--}}
@php
    $type = $user?->verificationBadge();
    $isOrganization = $type === \App\Enums\VerificationType::Organization;
    $label = $type ? $type->badgeLabel().' · verified by '.config('demoverse.brand') : '';
    $gradientId = 'dv-verified-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(8));
@endphp
@if ($type)
    <span {{ $attributes->class(['dv-verified-badge', 'dv-verified-badge--organization' => $isOrganization]) }}
        @if ($interactive) tabindex="0" @endif data-tooltip="{{ $label }}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
            @if ($isOrganization)
                <defs>
                    <linearGradient id="{{ $gradientId }}" x1="3" y1="2" x2="21" y2="22" gradientUnits="userSpaceOnUse">
                        <stop offset="0" stop-color="#fcd34d" />
                        <stop offset="0.5" stop-color="#e5a50a" />
                        <stop offset="1" stop-color="#b7791f" />
                    </linearGradient>
                </defs>
            @endif
            <path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"
                fill="{{ $isOrganization ? 'url(#'.$gradientId.')' : 'currentColor' }}" @if ($isOrganization) stroke="#a16207" stroke-width="1" @endif />
            <path d="m8.6 12.1 2.3 2.3 4.6-4.8" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" />
        </svg>
        <span class="sr-only">Verified account ({{ \Illuminate\Support\Str::lower($type->label()) }})</span>
    </span>
@endif
