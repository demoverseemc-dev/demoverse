@props(['project', 'showCreator' => true, 'pinned' => false])

{{--
    Project card. Expects: category, owner.profile, skills eager-loaded; members_count via withCount('members');
    optional is_saved via withExists(['savedBy as is_saved' => fn ($q) => $q->where('user_id', auth()->id())]).
--}}
@php
    $user = auth()->user();
    $isSaved = (bool) ($project->is_saved ?? false);
    $open = $project->collaboration_status === \App\Enums\CollaborationStatus::Open && $project->teamSize() < $project->max_team_size;
    $cover = $project->coverUrl();
@endphp

<article {{ $attributes->class('group card card-hover relative flex flex-col overflow-hidden') }}>
    <div class="media-frame aspect-[16/10]">
        @if ($cover)
            <img src="{{ $cover }}" alt="" loading="lazy" decoding="async" width="640" height="400">
        @else
            <div class="absolute inset-0 grid place-items-center text-brand-300">
                <x-lucide-image class="size-10" aria-hidden="true" />
            </div>
        @endif
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-brand-950/45 to-transparent"></div>
        @if ($project->category)
            <span class="badge badge-solid absolute bottom-3 left-3 shadow-sm">{{ $project->category->name }}</span>
        @endif
        @if ($pinned)
            <span class="badge badge-brand absolute left-3 top-3 shadow-sm"><x-lucide-pin class="size-3.5" aria-hidden="true" /> Pinned</span>
        @endif
    </div>

    @auth
        <button type="button"
            x-data="{ saved: @js($isSaved) }"
            x-on:dv:action="saved = $event.detail.saved"
            data-dv-action="{{ route('projects.bookmark', $project) }}" data-method="POST"
            :aria-pressed="saved.toString()"
            :aria-label="saved ? @js('Remove '.$project->title.' from saved') : @js('Save '.$project->title)"
            class="absolute right-3 top-3 z-10 grid size-10 place-items-center rounded-xl bg-white/90 text-brand-700 shadow-sm ring-1 ring-black/5 backdrop-blur transition hover:bg-white hover:text-brand-800">
            <x-lucide-bookmark class="size-[18px]" x-show="!saved" aria-hidden="true" />
            <x-lucide-bookmark-check class="size-[18px] fill-brand-200" x-show="saved" x-cloak aria-hidden="true" />
        </button>
    @else
        <a href="{{ route('login') }}" class="absolute right-3 top-3 z-10 grid size-10 place-items-center rounded-xl bg-white/90 text-brand-700 shadow-sm ring-1 ring-black/5" aria-label="Sign in to save {{ $project->title }}">
            <x-lucide-bookmark class="size-[18px]" aria-hidden="true" />
        </a>
    @endauth

    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-[17px] font-bold leading-snug text-ink">
            <a href="{{ route('projects.show', $project) }}" class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none">
                {{ $project->title }}
            </a>
        </h3>
        @if ($project->summary)
            <p class="mt-1.5 line-clamp-2 text-sm leading-relaxed text-ink-2">{{ $project->summary }}</p>
        @endif

        @if ($project->relationLoaded('skills') && $project->skills->isNotEmpty())
            <ul class="mt-3 flex flex-wrap gap-1.5" aria-label="Skills needed">
                @foreach ($project->skills->take(3) as $skill)
                    <li class="chip !px-2.5 !py-1 !text-xs">{{ $skill->name }}</li>
                @endforeach
                @if ($project->skills->count() > 3)
                    <li class="chip !px-2.5 !py-1 !text-xs text-ink-2">+{{ $project->skills->count() - 3 }}</li>
                @endif
            </ul>
        @endif

        <div class="mt-auto flex items-center justify-between gap-3 pt-4 text-[13px] font-medium text-ink-2">
            @if ($showCreator && $project->owner)
                <span class="relative z-10 flex min-w-0 items-center gap-2">
                    <x-ui.avatar :user="$project->owner" size="xs" />
                    <a href="{{ $project->owner->profileUrl() }}" class="truncate hover:text-brand-700">{{ $project->owner->name }}</a>
                    <x-ui.premium-badge :user="$project->owner" />
                    <x-ui.demo-badge :user="$project->owner" />
                </span>
            @endif
            <span class="flex shrink-0 items-center gap-3">
                <span class="flex items-center gap-1" title="Team size">
                    <x-lucide-users class="size-4" aria-hidden="true" />
                    <span>{{ $project->teamSize() }} / {{ $project->max_team_size }}</span>
                    <span class="sr-only">team members</span>
                </span>
                <span class="flex items-center gap-1.5">
                    <span @class(['size-2 rounded-full', 'bg-success' => $open, 'bg-ink-3' => ! $open]) aria-hidden="true"></span>
                    {{ $open ? 'Open' : 'Full' }}
                </span>
            </span>
        </div>
    </div>
</article>
