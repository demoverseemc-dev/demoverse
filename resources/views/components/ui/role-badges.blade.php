@props(['profile', 'limit' => null, 'variant' => 'brand'])

{{-- One badge per creative role (a profile can have several). Eager-load profile.creativeRoles to avoid N+1. --}}
@php
    $names = $profile?->roleNames() ?? [];
    $shown = $limit ? array_slice($names, 0, $limit) : $names;
    $hidden = count($names) - count($shown);
    $badge = $variant === 'solid' ? 'badge badge-solid' : 'badge badge-brand';
@endphp

@if ($names)
    <ul {{ $attributes->class('flex flex-wrap items-center gap-1.5') }} aria-label="Creative roles">
        @foreach ($shown as $name)
            <li class="{{ $badge }}">{{ $name }}</li>
        @endforeach
        @if ($hidden > 0)
            <li class="badge badge-neutral" title="{{ implode(', ', array_slice($names, count($shown))) }}">+{{ $hidden }}</li>
        @endif
    </ul>
@endif
