@props(['tone' => 'success', 'icon' => null])

{{-- Inline status message for auth pages (e.g. "We have emailed your password reset link."). --}}
@php
    $icon ??= $tone === 'success' ? 'circle-check' : 'info';
@endphp

<div role="status" {{ $attributes->class([
    'mb-6 flex items-start gap-3 rounded-2xl border px-4 py-3.5 text-[14.5px] font-medium leading-snug animate-fade-up',
    'border-emerald-200 bg-emerald-50/70 text-success-ink' => $tone === 'success',
    'border-brand-200 bg-brand-50/70 text-brand-800' => $tone !== 'success',
]) }}>
    <x-dynamic-component :component="'lucide-'.$icon" class="mt-0.5 size-[18px] shrink-0" aria-hidden="true" />
    <p class="min-w-0">{{ $slot }}</p>
</div>
