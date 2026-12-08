@php
    $user = auth()->user();
    $teamSize = $project->teamSize();
    $openSlots = max(0, $project->max_team_size - $teamSize);
    $isOpen = $project->collaboration_status === \App\Enums\CollaborationStatus::Open;
    $links = collect($project->external_links ?? [])->filter(fn ($link) => is_string($link) && $link !== '');
@endphp

<x-layouts.app :title="$project->title" :description="$project->summary">
    <div class="space-y-12">
        <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-1.5 text-sm font-medium text-ink-2">
            <a href="{{ route('projects.index') }}" class="hover:text-brand-700">Projects</a>
            <x-lucide-chevron-right class="size-4 shrink-0 text-ink-3" aria-hidden="true" />
            <span class="truncate text-ink" aria-current="page">{{ $project->title }}</span>
        </nav>

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">
            {{-- Main column --}}
            <article class="min-w-0 space-y-8" aria-labelledby="project-title">
                <div class="card overflow-hidden">
                    <x-projects.cover :project="$project" aspect="aspect-[16/9]">
                        @if ($project->category)
                            <span class="badge badge-solid absolute bottom-4 left-4 shadow-sm">{{ $project->category->name }}</span>
                        @endif
                    </x-projects.cover>

                    <div class="space-y-4 p-6 sm:p-8">
                        @if ($membership || $isOwner)
                            <x-projects.status-badges :project="$project" />
                        @endif
                        <h1 id="project-title" class="font-display text-3xl font-extrabold leading-tight tracking-tight text-ink sm:text-4xl">{{ $project->title }}</h1>
                        @if ($project->summary)
                            <p class="text-lg leading-relaxed text-ink-2">{{ $project->summary }}</p>
                        @endif

                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 pt-1 text-sm font-medium text-ink-2">
                            <span class="flex items-center gap-1.5"><x-lucide-flag class="size-4 text-brand-500" aria-hidden="true" /> {{ $project->stage->label() }}</span>
                            <span class="flex items-center gap-1.5"><x-lucide-users class="size-4 text-brand-500" aria-hidden="true" /> {{ $teamSize }} / {{ $project->max_team_size }} members</span>
                            @if ($project->published_at)
                                <span class="flex items-center gap-1.5"><x-lucide-calendar class="size-4 text-brand-500" aria-hidden="true" /> Published <time datetime="{{ $project->published_at->toIso8601String() }}">{{ $project->published_at->format('M j, Y') }}</time></span>
                            @endif
                        </div>
                    </div>
                </div>

                <x-projects.gallery :project="$project" />

                <section class="card p-6 sm:p-8" aria-labelledby="about-heading">
                    <h2 id="about-heading" class="section-title">About this project</h2>
                    <div class="prose-dv mt-5 break-words text-[15.5px]">
                        <p>{!! nl2br(e($project->description)) !!}</p>
                    </div>

                    @if ($project->skills->isNotEmpty())
                        <h3 class="mt-8 font-display text-base font-bold text-ink">Skills we're looking for</h3>
                        <ul class="mt-3 flex flex-wrap gap-2" aria-label="Required skills">
                            @foreach ($project->skills as $skill)
                                <li class="chip">{{ $skill->name }}</li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($links->isNotEmpty())
                        <h3 class="mt-8 font-display text-base font-bold text-ink">Links</h3>
                        <ul class="mt-3 flex flex-wrap gap-2">
                            @foreach ($links as $link)
                                <li>
                                    <a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow" class="chip gap-2 hover:border-brand-300 hover:bg-brand-50">
                                        <x-lucide-link class="size-3.5 text-brand-600" aria-hidden="true" />
                                        {{ preg_replace('/^www\./', '', parse_url($link, PHP_URL_HOST) ?: $link) }}
                                        <x-lucide-external-link class="size-3.5 text-ink-3" aria-hidden="true" />
                                        <span class="sr-only">(opens in a new tab)</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                <section class="card p-6 sm:p-8" aria-labelledby="team-heading">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <h2 id="team-heading" class="section-title">Team</h2>
                        <p class="text-sm font-medium text-ink-2">
                            {{ $teamSize }} of {{ $project->max_team_size }} spots filled
                            @if ($openSlots > 0 && $isOpen)
                                · <span class="text-success-ink">{{ $openSlots }} open</span>
                            @endif
                        </p>
                    </div>
                    <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                        @foreach ($members as $member)
                            <li class="flex items-center gap-3 rounded-2xl border border-line bg-surface-2/60 p-3.5">
                                <x-ui.avatar :user="$member" size="md" />
                                <div class="min-w-0 flex-1">
                                    <p class="flex items-center gap-1.5 text-[15px] font-semibold text-ink">
                                        <a href="{{ $member->profileUrl() }}" class="truncate hover:text-brand-700">{{ $member->name }}</a>
                                        <x-ui.verified-badge :user="$member" />
                                        <x-ui.premium-badge :user="$member" />
                                        <x-ui.demo-badge :user="$member" />
                                    </p>
                                    <p class="truncate text-sm text-ink-2">{{ $member->pivot->title ?: implode(' · ', array_slice($member->profile->roleNames(), 0, 2)) }}</p>
                                </div>
                                @if ($member->pivot->role === 'owner')
                                    <span class="badge badge-brand shrink-0"><x-lucide-crown class="size-3.5" aria-hidden="true" /> Owner</span>
                                @elseif ($member->pivot->can_edit)
                                    <span class="badge badge-neutral shrink-0"><x-lucide-pencil class="size-3.5" aria-hidden="true" /> Editor</span>
                                @endif
                            </li>
                        @endforeach
                        @if ($openSlots > 0 && $isOpen)
                            <li class="flex items-center gap-3 rounded-2xl border border-dashed border-brand-200 bg-brand-50/50 p-3.5 text-sm font-medium text-brand-800">
                                <span class="grid size-11 place-items-center rounded-full bg-white text-brand-500 ring-1 ring-brand-100"><x-lucide-user-plus class="size-5" aria-hidden="true" /></span>
                                {{ $openSlots }} {{ \Illuminate\Support\Str::plural('spot', $openSlots) }} open for collaborators
                            </li>
                        @endif
                    </ul>
                </section>
            </article>

            {{-- Sidebar --}}
            <aside class="space-y-6 lg:sticky lg:top-24" aria-label="Project details and actions">
                <section class="card space-y-6 p-6" aria-labelledby="status-heading">
                    <h2 id="status-heading" class="sr-only">Collaboration</h2>

                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-ink-2">Team</p>
                            <p class="mt-1 font-display text-2xl font-extrabold text-ink">{{ $teamSize }}<span class="text-base font-bold text-ink-2"> / {{ $project->max_team_size }}</span></p>
                        </div>
                        @if ($isOpen && $openSlots > 0)
                            <span class="badge badge-success"><span class="size-2 rounded-full bg-success" aria-hidden="true"></span> Open to collaborators</span>
                        @elseif ($openSlots === 0)
                            <span class="badge badge-neutral"><span class="size-2 rounded-full bg-ink-3" aria-hidden="true"></span> Team full</span>
                        @else
                            <span class="badge badge-neutral"><span class="size-2 rounded-full bg-ink-3" aria-hidden="true"></span> Not recruiting</span>
                        @endif
                    </div>

                    <div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="font-semibold text-ink" id="progress-label">{{ $project->stage->label() }}</span>
                            <span class="font-semibold tabular-nums text-brand-700">{{ $project->progress }}%</span>
                        </div>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-brand-100" role="progressbar" aria-labelledby="progress-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $project->progress }}" aria-valuetext="{{ $project->progress }}% complete">
                            <div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ $project->progress }}%"></div>
                        </div>
                    </div>

                    <div class="space-y-3 border-t border-line pt-6">
                        @switch($joinState)
                            @case('guest')
                                <x-sk.button :href="route('login')" block>Sign in to apply</x-sk.button>
                                <p class="text-center text-sm text-ink-2">New here? <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:underline">Create a free account</a></p>
                                @break

                            @case('owner')
                                <x-sk.button :href="route('projects.manage', $project)" block>Manage Team</x-sk.button>
                                <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline w-full justify-center"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit Project</a>
                                <a href="{{ route('projects.edit', $project) }}#gallery" class="btn btn-ghost w-full justify-center"><x-lucide-images class="size-4" aria-hidden="true" /> Add Photos &amp; Videos</a>
                                @unless ($project->isPublished())
                                    <x-sk.button variant="secondary" :action="route('projects.publish', $project)" method="POST" block>Publish Project</x-sk.button>
                                @endunless
                                @if ($pendingCount > 0)
                                    <a href="{{ route('projects.manage', $project) }}" class="flex items-center justify-center gap-2 rounded-xl bg-brand-50 px-3 py-2.5 text-sm font-semibold text-brand-800 ring-1 ring-brand-100 hover:bg-brand-100">
                                        <x-lucide-inbox class="size-4" aria-hidden="true" />
                                        {{ $pendingCount }} pending {{ \Illuminate\Support\Str::plural('request', $pendingCount) }}
                                    </a>
                                @endif
                                @break

                            @case('member')
                                <p class="flex items-center gap-2 rounded-xl bg-emerald-50 px-3.5 py-3 text-sm font-semibold text-success-ink">
                                    <x-lucide-circle-check class="size-5 shrink-0" aria-hidden="true" /> You're on the team
                                </p>
                                @if ($canEdit)
                                    <a href="{{ route('projects.edit', $project) }}" class="btn btn-outline w-full justify-center"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit Project</a>
                                    <a href="{{ route('projects.edit', $project) }}#gallery" class="btn btn-ghost w-full justify-center"><x-lucide-images class="size-4" aria-hidden="true" /> Add Photos &amp; Videos</a>
                                @endif
                                <x-sk.button variant="secondary" :action="route('projects.members.destroy', [$project, $user])" method="DELETE" confirm="Leave this project?" data-confirm-body="You'll lose access to the team. You can ask to join again later." data-confirm-label="Leave project" block>Leave Project</x-sk.button>
                                @break

                            @case('pending')
                                <p class="flex items-start gap-2 rounded-xl bg-amber-50 px-3.5 py-3 text-sm text-warning-ink">
                                    <x-lucide-hourglass class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                                    <span><span class="font-semibold">Request pending.</span> {{ $project->owner->name }} will be notified and can accept or decline.</span>
                                </p>
                                <x-sk.button variant="secondary" :action="route('collaboration-requests.destroy', $myRequest)" method="DELETE" confirm="Withdraw your request?" data-confirm-body="You can send a new request later." data-confirm-label="Withdraw" data-reload block>Withdraw Request</x-sk.button>
                                @break

                            @case('rejected')
                                <p class="flex items-start gap-2 rounded-xl bg-surface-2 px-3.5 py-3 text-sm text-ink-2 ring-1 ring-line">
                                    <x-lucide-info class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                                    <span><span class="font-semibold text-ink">Your request was declined.</span> Keep exploring — plenty of teams are looking for your skills.</span>
                                </p>
                                <a href="{{ route('projects.index', ['open' => 1]) }}" class="btn btn-outline w-full justify-center">Find open projects</a>
                                @break

                            @case('unverified')
                                <p class="text-sm text-ink-2">Verify your email address to request to join projects.</p>
                                <a href="{{ route('verification.notice') }}" class="btn btn-outline w-full justify-center"><x-lucide-mail class="size-4" aria-hidden="true" /> Verify email</a>
                                @break

                            @case('closed')
                                <x-sk.button disabled block>Not Accepting Requests</x-sk.button>
                                <p class="text-center text-sm text-ink-2">
                                    @if ($openSlots === 0)
                                        This team is full right now.
                                    @else
                                        The team isn't looking for new collaborators at the moment.
                                    @endif
                                </p>
                                @break

                            @default
                                <x-sk.button x-on:click="$dispatch('open-modal', 'apply')" block>Request to Join</x-sk.button>
                                <p class="text-center text-sm text-ink-2">{{ $project->owner->name }} reviews every request personally.</p>
                        @endswitch

                        @auth
                            <button type="button"
                                x-data="{ saved: @js($isSaved) }"
                                x-on:dv:action="saved = $event.detail.saved"
                                data-dv-action="{{ route('projects.bookmark', $project) }}" data-method="POST"
                                :aria-pressed="saved.toString()"
                                class="btn btn-ghost w-full justify-center">
                                <x-lucide-bookmark class="size-4" x-show="!saved" aria-hidden="true" />
                                <x-lucide-bookmark-check class="size-4 fill-brand-200" x-show="saved" x-cloak aria-hidden="true" />
                                <span x-text="saved ? 'Saved' : 'Save project'">{{ $isSaved ? 'Saved' : 'Save project' }}</span>
                            </button>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-ghost w-full justify-center"><x-lucide-bookmark class="size-4" aria-hidden="true" /> Sign in to save</a>
                        @endauth
                    </div>
                </section>

                @if ($project->owner)
                    <section class="card p-6" aria-labelledby="creator-heading">
                        <h2 id="creator-heading" class="text-xs font-semibold uppercase tracking-wider text-ink-2">Created by</h2>
                        <div class="mt-4 flex items-center gap-3.5">
                            <x-ui.avatar :user="$project->owner" size="lg" />
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-1.5 font-display text-lg font-bold text-ink">
                                    <a href="{{ $project->owner->profileUrl() }}" class="hover:text-brand-700">{{ $project->owner->name }}</a>
                                    <x-ui.verified-badge :user="$project->owner" />
                                    <x-ui.premium-badge :user="$project->owner" />
                                    <x-ui.demo-badge :user="$project->owner" />
                                </p>
                                <p class="truncate text-sm text-ink-2">{{ '@'.$project->owner->username }}</p>
                            </div>
                        </div>
                        @if ($project->owner->profile->headline)
                            <p class="mt-4 text-sm leading-relaxed text-ink-2">{{ $project->owner->profile->headline }}</p>
                        @endif
                        <a href="{{ $project->owner->profileUrl() }}" class="link-arrow mt-5">View profile <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                    </section>
                @endif
            </aside>
        </div>

        @if ($similar->isNotEmpty())
            <section aria-labelledby="similar-heading">
                <x-ui.section-heading title="Similar Projects" id="similar-heading" :href="route('projects.index', $project->category ? ['category' => $project->category->slug] : [])" link-label="Explore more" />
                <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($similar as $item)
                        <x-cards.project :project="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    @if ($joinState === 'can_request')
        <x-ui.modal name="apply" title="Request to join">
            <form method="POST" action="{{ route('collaboration-requests.store', $project) }}" data-dv-ajax class="space-y-5">
                @csrf
                <p class="text-sm leading-relaxed text-ink-2">
                    Tell {{ $project->owner->name }} how you'd like to contribute to <span class="font-semibold text-ink">{{ $project->title }}</span>.
                </p>
                <x-sk.input name="desired_role" label="Role you'd like" placeholder="e.g. 2D Animator" required hint="Shown as your title on the team if you're accepted." />
                <x-form.textarea name="message" label="Message" rows="5" maxlength="1000" placeholder="A short intro, relevant work and how much time you can give." />
                <div class="flex flex-col-reverse gap-3 pt-1 sm:flex-row sm:items-center sm:justify-end">
                    <button type="button" class="btn btn-ghost" x-on:click="$dispatch('close-modal', 'apply')">Cancel</button>
                    <x-sk.button type="submit">Send Request</x-sk.button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</x-layouts.app>
