@props(['compact' => false])

{{-- Payments are never processed by the platform: shown on offering pages, the request form and request pages. --}}
<div {{ $attributes->class([
    'flex items-start gap-3 rounded-2xl border border-brand-100 bg-lavender text-brand-900',
    'p-4' => ! $compact,
    'px-3.5 py-3' => $compact,
]) }} role="note">
    <span class="grid size-8 shrink-0 place-items-center rounded-xl bg-white text-brand-600 ring-1 ring-brand-100">
        <x-lucide-hand-coins class="size-4" aria-hidden="true" />
    </span>
    <p @class(['leading-relaxed', 'text-sm' => ! $compact, 'text-[13px]' => $compact])>
        <span class="font-semibold">{{ config('demoverse.brand') }} does not process payments.</span>
        Prices are indicative — agree on payment directly with the artist.
    </p>
</div>
