@props(['href' => null, 'compact' => false, 'size' => 'md'])

@php
    $mark = $size === 'lg' ? 'h-10' : ($size === 'sm' ? 'h-7' : 'h-8');
    $text = $size === 'lg' ? 'text-2xl' : ($size === 'sm' ? 'text-base' : 'text-lg');
    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('group inline-flex items-center gap-2.5 rounded-lg') }}
    @if ($compact) aria-label="{{ config('demoverse.brand') }} home" @endif>
    <img src="{{ asset('images/brand/demoverse-mark.png') }}" alt="" width="266" height="256" loading="eager" decoding="sync"
        class="{{ $mark }} w-auto shrink-0 select-none transition-transform duration-300 group-hover:-rotate-3" draggable="false">
    @unless ($compact)
        <span class="{{ $text }} font-display font-extrabold tracking-tight text-ink">{{ config('demoverse.brand') }}</span>
    @endunless
</{{ $tag }}>
