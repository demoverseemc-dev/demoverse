@props(['event'])

{{-- One real timeline entry (App\Models\ActivityEvent): thumbnail, description, subject link, relative time. --}}
@php
    $icon = match ($event->type) {
        'portfolio.created' => 'image',
        'project.published' => 'box',
        'project.joined' => 'users',
        'commission.opened' => 'palette',
        'user.followed' => 'user-plus',
        default => 'sparkles',
    };
    $title = $event->subjectTitle();
    $url = $event->subjectUrl();
    $thumbnail = $event->thumbnailUrl();
@endphp

<li {{ $attributes->class('group relative flex items-center gap-4 rounded-2xl border border-line bg-white p-3 pr-4 shadow-soft transition-colors hover:border-brand-200') }}>
    <span @class([
        'relative grid shrink-0 place-items-center overflow-hidden bg-brand-50 text-brand-600 ring-1 ring-brand-100',
        'size-14 rounded-xl sm:h-14 sm:w-20' => $event->type !== 'user.followed',
        'size-14 rounded-full' => $event->type === 'user.followed',
    ])>
        @if ($thumbnail)
            <img src="{{ $thumbnail }}" alt="" class="absolute inset-0 size-full object-cover" loading="lazy" decoding="async">
        @else
            <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
        @endif
    </span>
    <div class="min-w-0 flex-1">
        <p class="flex items-center gap-1.5 text-[15px] font-semibold text-ink">
            <x-dynamic-component :component="'lucide-'.$icon" class="size-4 shrink-0 text-brand-500" aria-hidden="true" />
            {{ $event->description() }}
        </p>
        @if ($title)
            <p class="mt-0.5 truncate text-sm text-ink-2">
                @if ($url)
                    <a href="{{ $url }}" class="font-medium text-brand-700 after:absolute after:inset-0 after:rounded-2xl after:content-[''] hover:underline focus-visible:outline-none">{{ $title }}</a>
                @else
                    {{ $title }}
                @endif
            </p>
        @endif
    </div>
    <time datetime="{{ $event->created_at->toIso8601String() }}" title="{{ $event->created_at->format('M j, Y g:i A') }}" class="shrink-0 text-xs font-medium text-ink-2">
        {{ $event->created_at->diffForHumans(short: true) }}
    </time>
</li>
