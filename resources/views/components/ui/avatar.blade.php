@props([
    'user' => null,
    'size' => 'md',
    'ring' => false,
    'eager' => false,   // always-visible avatars (app shell): load + decode before the first paint, no fallback flash
])

@php
    $sizes = [
        'xs' => 'size-7 text-[11px]',
        'sm' => 'size-9 text-xs',
        'md' => 'size-11 text-sm',
        'lg' => 'size-16 text-lg',
        'xl' => 'size-28 text-3xl sm:size-36 sm:text-4xl',
    ];
    $classes = $sizes[$size] ?? $sizes['md'];
    $url = $user?->avatarUrl();
    // Premium animated avatar: only while Premium is active (kept, not shown, after it ends).
    $animated = $user?->isPremium() ? $user->profile?->animatedAvatarUrl() : null;
    $name = $user?->name ?? 'User';
    $loading = $eager ? 'loading="eager" decoding="sync"' : 'loading="lazy" decoding="async"';
@endphp

<span {{ $attributes->class([
    'relative inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-brand-300 to-brand-600 font-display font-bold text-white select-none',
    $classes,
    'ring-4 ring-white shadow-lift' => $ring,
    'dv-avatar-has-animation' => $animated && $url,
]) }}>
    @if ($animated)
        {{-- The still avatar replaces the animation for anyone who prefers reduced motion (OS or app setting). --}}
        <img src="{{ $animated }}" alt="{{ $name }}" class="dv-avatar-animated size-full object-cover" {!! $loading !!}>
        @if ($url)
            <img src="{{ $url }}" alt="{{ $name }}" class="dv-avatar-static size-full object-cover" loading="lazy" decoding="async">
        @endif
    @elseif ($url)
        <img src="{{ $url }}" alt="{{ $name }}" class="size-full object-cover" {!! $loading !!}>
    @else
        <span aria-hidden="true">{{ $user?->initials() ?? '?' }}</span>
        <span class="sr-only">{{ $name }}</span>
    @endif
</span>
