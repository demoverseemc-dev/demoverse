@props(['offering'])

{{-- Commission offering card. Expects: artist.profile, category eager-loaded. --}}
@php
    $statusClass = match ($offering->status) {
        \App\Enums\OfferingStatus::Open => 'badge-success',
        \App\Enums\OfferingStatus::Paused => 'badge-warning',
        default => 'badge-neutral',
    };
@endphp

<article {{ $attributes->class('group card card-hover relative flex flex-col overflow-hidden') }}>
    <div class="media-frame aspect-[4/3]">
        @if ($offering->sampleImageUrl())
            <img src="{{ $offering->sampleImageUrl() }}" alt="" loading="lazy" decoding="async" width="600" height="450">
        @else
            <div class="absolute inset-0 grid place-items-center text-brand-300"><x-lucide-palette class="size-10" aria-hidden="true" /></div>
        @endif
        <span class="badge {{ $statusClass }} absolute left-3 top-3 shadow-sm">{{ $offering->status->label() }}</span>
    </div>
    <div class="flex flex-1 flex-col p-5">
        @if ($offering->category)
            <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $offering->category->name }}</p>
        @endif
        <h3 class="mt-1 font-display text-[17px] font-bold leading-snug text-ink">
            <a href="{{ route('commissions.show', $offering) }}" class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none">{{ $offering->title }}</a>
        </h3>
        <div class="mt-2 flex items-center gap-2 text-sm text-ink-2">
            <x-ui.avatar :user="$offering->artist" size="xs" />
            <span class="truncate">{{ $offering->artist->name }}</span>
            <x-ui.verified-badge :user="$offering->artist" />
            <x-ui.premium-badge :user="$offering->artist" />
            <x-ui.demo-badge :user="$offering->artist" />
        </div>
        <div class="mt-auto flex items-center justify-between gap-3 pt-4">
            <p class="font-display text-base font-extrabold text-ink">{{ $offering->priceLabel() }}</p>
            <p class="flex items-center gap-1 text-[13px] font-medium text-ink-2">
                <x-lucide-clock class="size-4" aria-hidden="true" /> ~{{ $offering->delivery_days }} days
            </p>
        </div>
    </div>
</article>
