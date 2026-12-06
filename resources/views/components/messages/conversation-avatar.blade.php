@props(['conversation', 'viewer', 'size' => 'md', 'eager' => false])

{{-- A person's round avatar for direct messages; a rounded-square group avatar (private, authorized URL) for groups. --}}
@if ($conversation->isGroup())
    @php
        $sizes = ['xs' => 'size-7 text-[11px]', 'sm' => 'size-9 text-xs', 'md' => 'size-11 text-sm', 'lg' => 'size-16 text-lg', 'xl' => 'size-20 text-xl'];
        $url = $conversation->avatarUrl();
    @endphp
    <span {{ $attributes->class(['relative inline-grid shrink-0 place-items-center overflow-hidden rounded-2xl bg-gradient-to-br from-brand-300 to-brand-700 font-display font-bold text-white select-none', $sizes[$size] ?? $sizes['md']]) }}>
        @if ($url)
            <img src="{{ $url }}" alt="" class="size-full object-cover" @if ($eager) loading="eager" decoding="sync" @else loading="lazy" decoding="async" @endif>
        @else
            <span aria-hidden="true">{{ $conversation->initials() }}</span>
        @endif
        <span class="sr-only">{{ $conversation->name }} (group)</span>
    </span>
@else
    <x-ui.avatar :user="$conversation->otherParticipant($viewer)" :size="$size" :eager="$eager" {{ $attributes }} />
@endif
