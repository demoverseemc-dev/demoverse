@props(['event'])

{{-- One public activity entry from someone the viewer follows. Expects user.profile eager-loaded. --}}
@php
    $actor = $event->user;
    $thumb = $event->thumbnailUrl();
    $url = $event->subjectUrl();
@endphp

<li {{ $attributes->class('flex items-start gap-3.5 py-4 first:pt-0 last:pb-0') }}>
    <a href="{{ $actor->profileUrl() }}" class="shrink-0 rounded-full focus-visible:ring-4 focus-visible:ring-brand-200" aria-label="{{ $actor->name }}, view profile">
        <x-ui.avatar :user="$actor" size="md" />
    </a>
    <div class="min-w-0 flex-1">
        <p class="text-[15px] leading-snug text-ink">
            <a href="{{ $actor->profileUrl() }}" class="font-semibold hover:text-brand-700">{{ $actor->name }}</a>
            <x-ui.verified-badge :user="$actor" />
            <x-ui.premium-badge :user="$actor" />
            <x-ui.demo-badge :user="$actor" />
            <span class="text-ink-2">{{ \Illuminate\Support\Str::lcfirst($event->description()) }}</span>
        </p>
        @if ($event->subjectTitle())
            @if ($url)
                <a href="{{ $url }}" class="mt-1 block truncate text-sm font-semibold text-brand-700 hover:text-brand-900">{{ $event->subjectTitle() }}</a>
            @else
                <p class="mt-1 truncate text-sm font-semibold text-ink">{{ $event->subjectTitle() }}</p>
            @endif
        @endif
        <p class="mt-1 text-xs text-ink-2">
            <time datetime="{{ $event->created_at?->toIso8601String() }}" title="{{ $event->created_at?->format('M j, Y g:i A') }}">{{ $event->created_at?->diffForHumans() }}</time>
        </p>
    </div>
    @if ($thumb)
        <a href="{{ $url ?? $actor->profileUrl() }}" class="group hidden shrink-0 sm:block" tabindex="-1" aria-hidden="true">
            <span class="media-frame block size-16 rounded-xl">
                <img src="{{ $thumb }}" alt="" loading="lazy" decoding="async" width="64" height="64">
            </span>
        </a>
    @endif
</li>
