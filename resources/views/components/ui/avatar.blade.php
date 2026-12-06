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
    $name = $user?->name ?? 'User';
@endphp

<span {{ $attributes->class([
    'relative inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-brand-300 to-brand-600 font-display font-bold text-white select-none',
    $classes,
    'ring-4 ring-white shadow-lift' => $ring,
]) }}>
    @if ($url)
        <img src="{{ $url }}" alt="{{ $name }}" class="size-full object-cover" @if ($eager) loading="eager" decoding="sync" @else loading="lazy" decoding="async" @endif>
    @else
        <span aria-hidden="true">{{ $user?->initials() ?? '?' }}</span>
        <span class="sr-only">{{ $name }}</span>
    @endif
</span>
