@props(['expr' => 'person', 'size' => 'sm', 'square' => false])

{{-- Avatar for Alpine x-for rows; {{ $expr }} must expose avatar, initials (and name). Text goes through x-text only. --}}
@php
    $sizes = ['xs' => 'size-7 text-[11px]', 'sm' => 'size-9 text-xs', 'md' => 'size-11 text-sm', 'lg' => 'size-16 text-lg', 'xl' => 'size-20 text-xl'];
@endphp

<span {{ $attributes->class(['relative inline-grid shrink-0 place-items-center overflow-hidden bg-gradient-to-br from-brand-300 to-brand-600 font-display font-bold text-white select-none', $sizes[$size] ?? $sizes['sm'], $square ? 'rounded-2xl' : 'rounded-full']) }}>
    <template x-if="{{ $expr }}.avatar">
        <img :src="{{ $expr }}.avatar" alt="" class="size-full object-cover">
    </template>
    <span x-show="!{{ $expr }}.avatar" x-text="{{ $expr }}.initials" aria-hidden="true"></span>
</span>
