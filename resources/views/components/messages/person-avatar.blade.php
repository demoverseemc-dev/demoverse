@props(['person' => null, 'size' => 'xs'])

{{--
    Avatar from a presented person array (App\Support\MessagePresenter::person). Same look as <x-ui.avatar>.
    With person = null it renders an empty slot that resources/js/components/messages.js fills (fillAvatar).
--}}
@php
    $sizes = ['xs' => 'size-7 text-[11px]', 'sm' => 'size-9 text-xs', 'md' => 'size-11 text-sm'];
    $avatar = $person['avatar'] ?? null;
@endphp

<span {{ $attributes->class(['relative inline-grid shrink-0 place-items-center overflow-hidden rounded-full bg-gradient-to-br from-brand-300 to-brand-600 font-display font-bold text-white select-none', $sizes[$size] ?? $sizes['xs']]) }}>
    <img @if ($avatar) src="{{ $avatar }}" @else hidden @endif alt="" class="size-full object-cover" loading="lazy" decoding="async">
    <span data-initials aria-hidden="true" @if ($avatar) hidden @endif>{{ $person['initials'] ?? '' }}</span>
    <span data-name class="sr-only">{{ $person['name'] ?? '' }}</span>
</span>
