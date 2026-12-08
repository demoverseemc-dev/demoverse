@props(['artist'])

{{--
    Artist card. Expects: profile, skills, portfolioItems (limit 3, public) eager-loaded;
    optional is_followed via withExists(['followers as is_followed' => fn ($q) => $q->where('follower_id', auth()->id())]);
    optional followers_count via withCount('followers').
--}}
@php
    $viewer = auth()->user();
    $profile = $artist->profile;
    $isFollowed = (bool) ($artist->is_followed ?? false);
    $previews = $artist->relationLoaded('portfolioItems') ? $artist->portfolioItems->take(3) : collect();
@endphp

{{-- No overflow clipping on the card itself: the Sakuga Follow button's effects must not be cut off. --}}
<article {{ $attributes->class('group card card-hover relative flex flex-col') }}>
    <div class="relative h-20 overflow-hidden rounded-t-[calc(var(--radius-card)-1px)] bg-gradient-to-br from-brand-300 via-brand-500 to-brand-700">
        @if ($profile->coverUrl())
            <img src="{{ $profile->coverUrl() }}" alt="" class="size-full object-cover opacity-90" loading="lazy" decoding="async">
        @else
            <svg class="decor absolute inset-0 size-full text-white/15" viewBox="0 0 300 80" preserveAspectRatio="none" aria-hidden="true">
                <path d="M120 80 200 0h40l-80 80Z M210 80 290 0h20l-80 80Z" fill="currentColor" />
            </svg>
        @endif
    </div>

    <div class="flex flex-1 flex-col px-5 pb-5">
        <div class="-mt-8 flex items-end justify-between gap-3">
            <x-ui.avatar :user="$artist" size="lg" ring />
            @if ($viewer && ! $viewer->is($artist))
                <div class="relative z-10" x-data="{ following: @js($isFollowed) }" x-on:dv:action="following = $event.detail.following; $el.querySelector('sakuga-button').textContent = following ? 'Following' : 'Follow'">
                    <x-sk.button
                        :variant="$isFollowed ? 'secondary' : 'primary'"
                        size="sm"
                        :action="route('artists.follow', $artist)"
                        method="POST"
                        :aria-label="($isFollowed ? 'Unfollow ' : 'Follow ').$artist->name"
                    >{{ $isFollowed ? 'Following' : 'Follow' }}</x-sk.button>
                </div>
            @endif
        </div>

        <h3 class="mt-3 flex items-center gap-1.5 font-display text-[17px] font-bold text-ink">
            <a href="{{ $artist->profileUrl() }}" class="truncate after:absolute after:inset-0 after:content-[''] focus-visible:outline-none">{{ $artist->name }}</a>
            <x-ui.verified-badge :user="$artist" />
            <x-ui.premium-badge :user="$artist" />
            <x-ui.demo-badge :user="$artist" class="relative z-10" />
        </h3>
        <p class="text-sm text-ink-2">{{ '@'.$artist->username }}</p>

        <div class="mt-2.5 flex flex-wrap items-center gap-1.5">
            <x-ui.role-badges :profile="$profile" :limit="3" />
            @if ($profile->commission_status === \App\Enums\CommissionAvailability::Open)
                <span class="badge badge-success">Commissions open</span>
            @endif
        </div>

        @if ($profile->bio)
            <p class="mt-3 line-clamp-2 text-sm leading-relaxed text-ink-2">{{ $profile->bio }}</p>
        @endif

        @if ($artist->relationLoaded('skills') && $artist->skills->isNotEmpty())
            <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Skills">
                @foreach ($artist->skills->take(4) as $skill)
                    <li class="chip !px-2.5 !py-1 !text-xs">{{ $skill->name }}</li>
                @endforeach
            </ul>
        @endif

        @if ($previews->isNotEmpty())
            <div class="mt-4 grid grid-cols-3 gap-2" aria-hidden="true">
                @foreach ($previews as $item)
                    <div class="media-frame aspect-square rounded-lg">
                        <img src="{{ $item->imageUrl() }}" alt="" loading="lazy" decoding="async">
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</article>
