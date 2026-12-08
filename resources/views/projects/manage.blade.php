@php
    $teamSize = $members->count();
@endphp

<x-layouts.app :title="'Manage '.$project->title">
    <div class="space-y-8"
        x-data="{ pending: {{ $pending->count() }}, team: {{ $teamSize }}, max: {{ $project->max_team_size }} }"
        x-on:request-handled="pending = $event.detail.pending_count ?? Math.max(0, pending - 1); team = $event.detail.team_size ?? team"
        x-on:member-removed="team = $event.detail.team_size ?? Math.max(1, team - 1)">

        <header class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0">
                <a href="{{ route('projects.show', $project) }}" class="link-arrow"><x-lucide-arrow-left class="size-4" aria-hidden="true" /> Back to project</a>
                <h1 class="mt-4 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Manage team</h1>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <p class="break-words text-[15px] font-semibold text-ink-2">{{ $project->title }}</p>
                    <x-projects.status-badges :project="$project" />
                </div>
            </div>
            <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline shrink-0"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit Project</a>
        </header>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card flex items-center gap-4 p-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-lucide-users class="size-5" aria-hidden="true" /></span>
                <div>
                    <p class="font-display text-2xl font-extrabold leading-none text-ink" aria-live="polite"><span x-text="team">{{ $teamSize }}</span> / {{ $project->max_team_size }}</p>
                    <p class="mt-1.5 text-sm font-medium text-ink-2">Team members</p>
                </div>
            </div>
            <div class="card flex items-center gap-4 p-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-lucide-inbox class="size-5" aria-hidden="true" /></span>
                <div>
                    <p class="font-display text-2xl font-extrabold leading-none text-ink" aria-live="polite" x-text="pending">{{ $pending->count() }}</p>
                    <p class="mt-1.5 text-sm font-medium text-ink-2">Pending requests</p>
                </div>
            </div>
            <div class="card flex items-center gap-4 p-5">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100"><x-lucide-user-plus class="size-5" aria-hidden="true" /></span>
                <div>
                    <p class="font-display text-lg font-bold leading-tight text-ink">
                        {{ $project->collaboration_status === \App\Enums\CollaborationStatus::Open ? 'Recruiting' : 'Not recruiting' }}
                    </p>
                    <a href="{{ route('projects.edit', $project) }}" class="mt-1 inline-block text-sm font-semibold text-brand-700 hover:underline">Change in settings</a>
                </div>
            </div>
        </div>

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
            <div class="min-w-0 space-y-8">
                {{-- Pending requests --}}
                <section class="card p-6 sm:p-7" aria-labelledby="pending-heading">
                    <h2 id="pending-heading" class="section-title">Pending requests</h2>

                    <p x-show="pending === 0" @if ($pending->isNotEmpty()) x-cloak @endif class="mt-5 rounded-2xl border border-dashed border-brand-200 bg-brand-50/40 px-5 py-8 text-center text-sm text-ink-2">
                        No pending requests. New requests from artists will show up here and in your notifications.
                    </p>

                    @if ($pending->isNotEmpty())
                        <ul class="mt-5 space-y-4">
                            @foreach ($pending as $collabRequest)
                                <li x-data="{ gone: false }" x-show="!gone" x-transition.opacity.duration.300ms
                                    x-on:dv:action="gone = true; $dispatch('request-handled', $event.detail)"
                                    class="rounded-2xl border border-line bg-surface-2/50 p-5">
                                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                                        <x-ui.avatar :user="$collabRequest->user" size="md" />
                                        <div class="min-w-0 flex-1">
                                            <p class="flex flex-wrap items-center gap-1.5 font-semibold text-ink">
                                                <a href="{{ $collabRequest->user->profileUrl() }}" class="hover:text-brand-700">{{ $collabRequest->user->name }}</a>
                                                <x-ui.verified-badge :user="$collabRequest->user" />
                                                <x-ui.premium-badge :user="$collabRequest->user" />
                                                <x-ui.demo-badge :user="$collabRequest->user" />
                                            </p>
                                            <p class="mt-0.5 text-sm text-ink-2">
                                                Wants to join as <span class="font-semibold text-ink">{{ $collabRequest->desired_role ?: 'a collaborator' }}</span>
                                                · <time datetime="{{ $collabRequest->created_at->toIso8601String() }}">{{ $collabRequest->created_at->diffForHumans() }}</time>
                                            </p>
                                            @if ($collabRequest->message)
                                                <blockquote class="mt-3 break-words rounded-xl border-l-4 border-brand-200 bg-white px-4 py-3 text-[15px] leading-relaxed text-ink">{!! nl2br(e($collabRequest->message)) !!}</blockquote>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="mt-4 flex flex-wrap items-center justify-end gap-3">
                                        <x-sk.button size="sm" variant="secondary" :action="route('collaboration-requests.update', $collabRequest)" method="PATCH" data-payload='{"status":"rejected"}' confirm="Decline this request?" data-confirm-body="{{ $collabRequest->user->name }} will be notified." data-confirm-label="Decline">Decline</x-sk.button>
                                        <x-sk.button size="sm" :action="route('collaboration-requests.update', $collabRequest)" method="PATCH" data-payload='{"status":"accepted"}'>Accept</x-sk.button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                {{-- Team --}}
                <section class="card p-6 sm:p-7" aria-labelledby="team-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <h2 id="team-heading" class="section-title">Team</h2>
                        <p class="text-sm text-ink-2">Editors can change the project's content, but not its settings or team.</p>
                    </div>
                    <ul class="mt-5 divide-y divide-line">
                        @foreach ($members as $member)
                            @php($isOwnerRow = $member->pivot->role === 'owner')
                            <li x-data="{
                                    gone: false,
                                    canEdit: @js((bool) $member->pivot->can_edit),
                                    busy: false,
                                    async toggle() {
                                        if (this.busy) return;
                                        this.busy = true;
                                        const next = !this.canEdit;
                                        this.canEdit = next;
                                        try {
                                            const data = await window.DV.request(@js(route('projects.members.update', [$project, $member])), { method: 'PATCH', body: { can_edit: next } });
                                            window.DV.toast(data.message);
                                        } catch (error) {
                                            this.canEdit = !next;
                                            window.DV.errorToast(error.message);
                                        } finally {
                                            this.busy = false;
                                        }
                                    },
                                }"
                                x-show="!gone" x-transition.opacity.duration.300ms
                                class="flex flex-col gap-4 py-5 first:pt-0 last:pb-0 md:flex-row md:items-center">
                                <div class="flex min-w-0 flex-1 items-center gap-3">
                                    <x-ui.avatar :user="$member" size="md" />
                                    <div class="min-w-0">
                                        <p class="flex flex-wrap items-center gap-1.5 font-semibold text-ink">
                                            <a href="{{ $member->profileUrl() }}" class="truncate hover:text-brand-700">{{ $member->name }}</a>
                                            <x-ui.verified-badge :user="$member" />
                                            <x-ui.premium-badge :user="$member" />
                                            <x-ui.demo-badge :user="$member" />
                                            @if ($isOwnerRow)
                                                <span class="badge badge-brand"><x-lucide-crown class="size-3.5" aria-hidden="true" /> Owner</span>
                                            @endif
                                        </p>
                                        <p class="text-sm text-ink-2">{{ '@'.$member->username }}
                                            @if ($member->pivot->joined_at)
                                                · joined {{ \Illuminate\Support\Carbon::parse($member->pivot->joined_at)->diffForHumans() }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <form method="POST" action="{{ route('projects.members.update', [$project, $member]) }}" data-dv-ajax class="w-full md:w-60">
                                    @csrf
                                    @method('PATCH')
                                    <label for="title-{{ $member->id }}" class="sr-only">Title for {{ $member->name }}</label>
                                    <div class="flex gap-2">
                                        <input id="title-{{ $member->id }}" name="title" type="text" maxlength="60" value="{{ $member->pivot->title }}" placeholder="Title, e.g. 2D Animator" class="control !py-2 text-sm">
                                        <button type="submit" class="btn btn-outline btn-sm shrink-0">Save</button>
                                    </div>
                                    <p class="field-error" data-error-for="title" role="alert"></p>
                                </form>

                                <div class="flex items-center justify-between gap-4 md:w-56 md:justify-end">
                                    @if ($isOwnerRow)
                                        <span class="text-sm font-medium text-ink-2">Full access</span>
                                    @else
                                        <span class="flex items-center gap-2.5">
                                            <span class="text-sm font-medium text-ink" id="can-edit-{{ $member->id }}">Can edit</span>
                                            <button type="button" role="switch" :aria-checked="canEdit.toString()" aria-checked="{{ $member->pivot->can_edit ? 'true' : 'false' }}"
                                                aria-labelledby="can-edit-{{ $member->id }}" aria-describedby="member-name-{{ $member->id }}"
                                                x-on:click="toggle()" :aria-busy="busy.toString()"
                                                class="relative inline-flex h-7 w-12 shrink-0 items-center rounded-full transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-500"
                                                :class="canEdit ? 'bg-brand-600' : 'bg-line-strong'">
                                                <span class="inline-block size-5 rounded-full bg-white shadow transition-transform" :class="canEdit ? 'translate-x-6' : 'translate-x-1'" aria-hidden="true"></span>
                                            </button>
                                            <span id="member-name-{{ $member->id }}" class="sr-only">{{ $member->name }}</span>
                                        </span>
                                        <button type="button" class="btn btn-danger-ghost btn-sm"
                                            data-dv-action="{{ route('projects.members.destroy', [$project, $member]) }}" data-method="DELETE"
                                            data-confirm="Remove {{ $member->name }} from the team?" data-confirm-body="They will lose access to the project and can't request to join again." data-confirm-label="Remove"
                                            x-on:dv:action="gone = true; $dispatch('member-removed', $event.detail)"
                                            aria-label="Remove {{ $member->name }} from the team">
                                            <x-lucide-user-minus class="size-4" aria-hidden="true" /> Remove
                                        </button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            </div>

            {{-- Past requests --}}
            <aside class="card p-6" aria-labelledby="past-heading">
                <h2 id="past-heading" class="font-display text-lg font-bold text-ink">Past requests</h2>
                @if ($past->isEmpty())
                    <p class="mt-3 text-sm text-ink-2">Requests you accept or decline will be listed here.</p>
                @else
                    <ul class="mt-4 space-y-4">
                        @foreach ($past as $collabRequest)
                            <li class="flex items-center gap-3">
                                <x-ui.avatar :user="$collabRequest->user" size="sm" />
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-semibold text-ink">
                                        <a href="{{ $collabRequest->user->profileUrl() }}" class="hover:text-brand-700">{{ $collabRequest->user->name }}</a>
                                    </p>
                                    <p class="truncate text-xs text-ink-2">{{ $collabRequest->desired_role ?: 'Collaborator' }} · {{ ($collabRequest->responded_at ?? $collabRequest->updated_at)->diffForHumans() }}</p>
                                </div>
                                <x-projects.request-status :status="$collabRequest->status" class="shrink-0" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.app>
