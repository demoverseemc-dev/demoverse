<x-layouts.app title="My Projects">
    <div class="space-y-8">
        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Your studio</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">My Projects</h1>
                <p class="mt-2 text-[15px] text-ink-2">Projects you run, teams you're part of and requests you've sent.</p>
            </div>
            <x-sk.button :href="route('projects.create')" class="shrink-0">Create Project</x-sk.button>
        </header>

        <x-sk.tabs group="mine" label="My projects sections" :tabs="[
            'owned' => 'Owned ('.$owned->count().')',
            'collaborating' => 'Collaborating ('.$collaborating->count().')',
            'requests' => 'Requests ('.$requests->count().')',
        ]" :selected="$tab" sync-url />

        {{-- Owned --}}
        <section data-tab-panel="mine:owned" @if ($tab !== 'owned') hidden @endif aria-label="Projects you own">
            @if ($owned->isEmpty())
                <x-ui.empty-state icon="folder-kanban" title="You haven't created a project yet" description="Share an idea, list the skills you need and start building your team.">
                    <x-sk.button :href="route('projects.create')">Create Project</x-sk.button>
                </x-ui.empty-state>
            @else
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-white px-4 py-3 text-sm">
                    <p class="flex items-center gap-2 text-ink-2">
                        <x-lucide-pin class="size-4 text-brand-600" aria-hidden="true" />
                        <span><strong class="font-semibold text-ink">{{ min($pinnedCount, $pinLimit) }} of {{ $pinLimit }}</strong> {{ \Illuminate\Support\Str::plural('pin', $pinLimit) }} used — pinned projects appear first on your profile.</span>
                    </p>
                    @unless ($isPremium)
                        <a href="{{ route('premium.show') }}" class="link-arrow">Pin up to {{ config('premium.plans.premium.pinned_projects') }} with Premium</a>
                    @endunless
                </div>
                <ul class="space-y-4">
                    @foreach ($owned as $project)
                        <li x-data="{ gone: false }" x-show="!gone" x-on:dv:success="gone = true" class="card flex flex-col gap-5 p-4 sm:flex-row sm:items-center sm:p-5">
                            <a href="{{ route('projects.show', $project) }}" class="block shrink-0 overflow-hidden rounded-2xl sm:w-48" tabindex="-1" aria-hidden="true">
                                <x-projects.cover :project="$project" aspect="aspect-[16/10]" alt="" />
                            </a>
                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-projects.status-badges :project="$project" />
                                    @if ($project->pinned_at)
                                        <span class="badge badge-brand"><x-lucide-pin class="size-3.5" aria-hidden="true" /> Pinned</span>
                                    @endif
                                </div>
                                <h2 class="font-display text-lg font-bold leading-snug text-ink">
                                    <a href="{{ route('projects.show', $project) }}" class="hover:text-brand-700">{{ $project->title }}</a>
                                </h2>
                                <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-2">
                                    @if ($project->category)
                                        <span>{{ $project->category->name }}</span>
                                    @endif
                                    <span class="flex items-center gap-1"><x-lucide-users class="size-4" aria-hidden="true" /> {{ $project->members_count }} / {{ $project->max_team_size }}</span>
                                    <span>Updated {{ $project->updated_at->diffForHumans() }}</span>
                                </p>
                                @if ($project->pending_requests_count > 0)
                                    <a href="{{ route('projects.manage', $project) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-brand-50 px-2.5 py-1 text-sm font-semibold text-brand-800 ring-1 ring-brand-100 hover:bg-brand-100">
                                        <x-lucide-inbox class="size-4" aria-hidden="true" />
                                        {{ $project->pending_requests_count }} pending {{ \Illuminate\Support\Str::plural('request', $project->pending_requests_count) }}
                                    </a>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0 sm:justify-end">
                                @unless ($project->isPublished())
                                    <x-sk.button size="sm" :action="route('projects.publish', $project)" method="POST">Publish</x-sk.button>
                                @endunless
                                @if ($project->isPublished())
                                    <button type="button" class="btn btn-outline btn-sm" data-dv-action="{{ route('projects.pin', $project) }}" data-reload
                                        aria-pressed="{{ $project->pinned_at ? 'true' : 'false' }}" aria-label="{{ $project->pinned_at ? 'Unpin' : 'Pin' }} {{ $project->title }}">
                                        @if ($project->pinned_at)
                                            <x-lucide-pin-off class="size-4" aria-hidden="true" /> Unpin
                                        @else
                                            <x-lucide-pin class="size-4" aria-hidden="true" /> Pin
                                        @endif
                                    </button>
                                @endif
                                <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline btn-sm"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit</a>
                                <a href="{{ route('projects.manage', $project) }}" class="btn btn-outline btn-sm"><x-lucide-users class="size-4" aria-hidden="true" /> Manage</a>
                                <form method="POST" action="{{ route('projects.destroy', $project) }}" data-dv-ajax data-dv-confirm="Delete “{{ $project->title }}”?" data-dv-confirm-body="The project, its team and all collaboration requests will be removed. This can't be undone." data-dv-confirm-label="Delete project">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger-ghost btn-sm" aria-label="Delete {{ $project->title }}"><x-lucide-trash-2 class="size-4" aria-hidden="true" /> Delete</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Collaborating --}}
        <section data-tab-panel="mine:collaborating" @if ($tab !== 'collaborating') hidden @endif aria-label="Projects you collaborate on">
            @if ($collaborating->isEmpty())
                <x-ui.empty-state icon="handshake" title="You're not on any teams yet" description="Find a project that needs your skills and send a request to join.">
                    <x-sk.button :href="route('projects.index', ['open' => 1])">Explore Projects</x-sk.button>
                </x-ui.empty-state>
            @else
                <ul class="space-y-4">
                    @foreach ($collaborating as $project)
                        <li class="card flex flex-col gap-5 p-4 sm:flex-row sm:items-center sm:p-5">
                            <a href="{{ route('projects.show', $project) }}" class="block shrink-0 overflow-hidden rounded-2xl sm:w-48" tabindex="-1" aria-hidden="true">
                                <x-projects.cover :project="$project" aspect="aspect-[16/10]" alt="" />
                            </a>
                            <div class="min-w-0 flex-1 space-y-2">
                                <p class="flex flex-wrap items-center gap-1.5">
                                    @if ($project->pivot->title)
                                        <span class="badge badge-brand">{{ $project->pivot->title }}</span>
                                    @endif
                                    @if ($project->pivot->can_edit)
                                        <span class="badge badge-neutral"><x-lucide-pencil class="size-3.5" aria-hidden="true" /> Editor</span>
                                    @endif
                                    @unless ($project->isPublished())
                                        <span class="badge badge-warning">Draft</span>
                                    @endunless
                                </p>
                                <h2 class="font-display text-lg font-bold leading-snug text-ink">
                                    <a href="{{ route('projects.show', $project) }}" class="hover:text-brand-700">{{ $project->title }}</a>
                                </h2>
                                <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-ink-2">
                                    <span class="flex items-center gap-1.5">
                                        <x-ui.avatar :user="$project->owner" size="xs" />
                                        <a href="{{ $project->owner->profileUrl() }}" class="hover:text-brand-700">{{ $project->owner->name }}</a>
                                        <x-ui.demo-badge :user="$project->owner" />
                                    </span>
                                    <span class="flex items-center gap-1"><x-lucide-users class="size-4" aria-hidden="true" /> {{ $project->members_count }} / {{ $project->max_team_size }}</span>
                                    @if ($project->pivot->joined_at)
                                        <span>Joined {{ \Illuminate\Support\Carbon::parse($project->pivot->joined_at)->diffForHumans() }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:shrink-0">
                                @if ($project->pivot->can_edit)
                                    <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline btn-sm"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit</a>
                                @endif
                                <a href="{{ route('projects.show', $project) }}" class="btn btn-outline btn-sm">Open</a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Requests --}}
        <section data-tab-panel="mine:requests" @if ($tab !== 'requests') hidden @endif aria-label="Requests you've sent">
            @if ($requests->isEmpty())
                <x-ui.empty-state icon="send" title="No requests sent" description="When you ask to join a project, you can follow its status here.">
                    <x-sk.button :href="route('projects.index', ['open' => 1])">Explore Projects</x-sk.button>
                </x-ui.empty-state>
            @else
                <ul class="card divide-y divide-line">
                    @foreach ($requests as $collabRequest)
                        @php($project = $collabRequest->project)
                        <li class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center" x-data="{ status: @js($collabRequest->status->value), label: @js($collabRequest->status === \App\Enums\CollaborationRequestStatus::Rejected ? 'Declined' : $collabRequest->status->label()) }"
                            x-on:dv:action="status = $event.detail.status; label = $event.detail.status_label">
                            <div class="min-w-0 flex-1">
                                <p class="font-display text-base font-bold text-ink">
                                    @can('view', $project)
                                        <a href="{{ route('projects.show', $project) }}" class="hover:text-brand-700">{{ $project->title }}</a>
                                    @else
                                        {{ $project->title }} <span class="text-sm font-medium text-ink-2">(no longer public)</span>
                                    @endcan
                                </p>
                                <p class="mt-1 text-sm text-ink-2">
                                    As <span class="font-semibold text-ink">{{ $collabRequest->desired_role ?: 'collaborator' }}</span>
                                    · by {{ $project->owner->name }}
                                    · sent {{ $collabRequest->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3 sm:shrink-0">
                                <x-projects.request-status :status="$collabRequest->status" aria-live="polite" x-text="label" ::class="{
                                    'badge-warning': status === 'pending',
                                    'badge-success': status === 'accepted',
                                    'badge-danger': status === 'rejected',
                                    'badge-neutral': status === 'withdrawn',
                                }" />
                                @if ($collabRequest->isPending())
                                    <button type="button" class="btn btn-ghost btn-sm" x-show="status === 'pending'"
                                        data-dv-action="{{ route('collaboration-requests.destroy', $collabRequest) }}" data-method="DELETE"
                                        data-confirm="Withdraw your request?" data-confirm-body="You can send a new request later." data-confirm-label="Withdraw">
                                        Withdraw
                                    </button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
