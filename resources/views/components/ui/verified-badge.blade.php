@props(['user'])

{{-- Only rendered for accounts verified by platform staff (users.verified_at). Never shown by default. --}}
@if ($user?->isPlatformVerified())
    <span {{ $attributes->class('inline-flex text-brand-600') }} title="Verified by {{ config('demoverse.brand') }}">
        <x-lucide-badge-check class="size-[1.1em]" aria-hidden="true" />
        <span class="sr-only">Verified account</span>
    </span>
@endif
