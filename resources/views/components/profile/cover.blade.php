@props(['profile', 'profileStyle' => null])

{{--
    Profile cover banner. Without Premium customization: the artist's cover image, or the brand gradient with
    diagonal light slabs (reference image 1). With Premium ($profileStyle = App\Support\ProfileStyle): an animated
    banner, else a chosen gradient preset, else the cover image — positioned at the chosen focal point.
--}}
@php
    $cover = $profile->coverUrl();
    $animated = $profileStyle?->animatedBannerUrl;
    $preset = $profileStyle?->bannerBackground();
    $focus = $profileStyle?->bannerFocus ?? \App\Support\ProfileStyle::DEFAULT_BANNER_FOCUS;
    $position = 'object-position: 50% '.$focus.'%';
@endphp

<div {{ $attributes->class('relative overflow-hidden bg-gradient-to-br from-brand-800 via-brand-600 to-brand-400') }}
    @if ($preset && ! $animated) style="background-image: {{ $preset }}" @endif>
    @if ($animated)
        <img src="{{ $animated }}" alt="" class="dv-banner-animated absolute inset-0 size-full object-cover" style="{{ $position }}" decoding="async">
        @if ($cover)
            {{-- Shown instead of the animation for people who prefer reduced motion. --}}
            <img src="{{ $cover }}" alt="" class="dv-banner-static absolute inset-0 size-full object-cover" style="{{ $position }}" loading="lazy" decoding="async">
        @endif
        <div class="decor absolute inset-0 bg-gradient-to-t from-brand-950/30 via-transparent to-transparent"></div>
    @elseif ($cover && ! $preset)
        <img src="{{ $cover }}" alt="" class="absolute inset-0 size-full object-cover" style="{{ $position }}" decoding="async">
        <div class="decor absolute inset-0 bg-gradient-to-t from-brand-950/30 via-transparent to-transparent"></div>
    @else
        <svg class="decor absolute inset-0 size-full" viewBox="0 0 1200 300" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
            <defs>
                <linearGradient id="dv-cover-slab" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#fff" stop-opacity=".28" />
                    <stop offset="1" stop-color="#fff" stop-opacity=".04" />
                </linearGradient>
            </defs>
            <path d="M560 300 820 0h150L710 300Z" fill="url(#dv-cover-slab)" />
            <path d="M760 300 1020 0h70L830 300Z" fill="#fff" fill-opacity=".12" />
            <path d="M880 300 1140 0h160v40L1040 300Z" fill="url(#dv-cover-slab)" />
            <path d="M330 300 590 0h28L358 300Z" fill="#fff" fill-opacity=".14" />
            <path d="M-40 300 220 0h40L0 300Z" fill="#fff" fill-opacity=".06" />
            <circle cx="1080" cy="60" r="2.5" fill="#fff" fill-opacity=".7" />
            <circle cx="460" cy="70" r="1.8" fill="#fff" fill-opacity=".6" />
            <circle cx="980" cy="230" r="1.5" fill="#fff" fill-opacity=".55" />
            <path d="M150 64l3 9 9 3-9 3-3 9-3-9-9-3 9-3Z" fill="#fff" fill-opacity=".55" />
        </svg>
    @endif
    {{ $slot }}
</div>
