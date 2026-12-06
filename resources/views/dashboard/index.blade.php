@php
    $firstName = \Illuminate\Support\Str::of($user->name)->trim()->explode(' ')->first() ?: $user->username;
    $completed = collect($checklist)->where('done', true)->count();
    $totalSteps = count($checklist);
    $onboardingDone = $completed === $totalSteps;
    $hour = (int) now()->format('G');
@endphp

<x-layouts.app title="Dashboard">
    <div class="space-y-8 lg:space-y-10">
        {{-- Welcome header --}}
        <header class="relative rounded-[var(--radius-card)] border border-brand-100 bg-gradient-to-br from-white via-brand-50 to-brand-100 px-6 py-7 shadow-soft sm:px-8 sm:py-9">
            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4 sm:gap-5">
                    <x-ui.avatar :user="$user" size="lg" ring />
                    <div class="min-w-0">
                        <p class="eyebrow">
                            <time datetime="{{ now()->toDateString() }}">{{ now()->format('l, F j') }}</time>
                        </p>
                        <h1 class="mt-2 font-display text-[1.75rem] font-extrabold leading-tight tracking-tight text-ink sm:text-[2.1rem]">
                            Welcome back, <span class="text-gradient">{{ $firstName }}</span>
                        </h1>
                        <p class="mt-1.5 text-[15px] text-ink-2">
                            @if ($incomingRequestCount > 0)
                                You have {{ $incomingRequestCount }} {{ \Illuminate\Support\Str::plural('collaboration request', $incomingRequestCount) }} waiting for a reply.
                            @elseif ($hour < 12)
                                A fresh morning for fresh ideas — here's what's happening in your creative circle.
                            @else
                                Here's what's happening in your creative circle today.
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    <a href="{{ $user->profileUrl() }}" class="btn btn-outline btn-sm">
                        <x-lucide-user class="size-4" aria-hidden="true" /> View profile
                    </a>
                    <a href="{{ route('settings.edit') }}" class="btn btn-ghost btn-sm">
                        <x-lucide-settings class="size-4" aria-hidden="true" /> Settings
                    </a>
                </div>
            </div>
        </header>

        {{-- Quick actions --}}
        <section aria-labelledby="quick-actions-title">
            <h2 id="quick-actions-title" class="sr-only">Quick actions</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-dashboard.quick-action primary title="Create a project" icon="folder-plus" :href="route('projects.create')" cta="Create Project"
                    description="Pitch an idea, list the roles you need, and start building a team." class="sm:col-span-2 lg:col-span-1" />
                <x-dashboard.quick-action title="Upload artwork" icon="image-plus" :href="route('portfolio.create')" cta="Upload Artwork"
                    description="Add a new piece to your portfolio and show what you can do." />
                <x-dashboard.quick-action title="Explore artists" icon="users" :href="route('artists.index')" cta="Explore Artists"
                    description="Find animators, illustrators and developers to work with." />
            </div>
        </section>

        {{-- Onboarding checklist (only while incomplete) --}}
        @unless ($onboardingDone)
            <section class="card p-5 sm:p-7" aria-labelledby="onboarding-title">
                <div class="flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
                    <div>
                        <p class="eyebrow !text-brand-700">Getting started</p>
                        <h2 id="onboarding-title" class="mt-2 font-display text-xl font-bold tracking-tight text-ink">Complete your creator profile</h2>
                        <p class="mt-1 text-[15px] text-ink-2">A complete profile gets better project and artist recommendations.</p>
                    </div>
                    <div class="w-full md:w-64">
                        <div class="flex items-center justify-between text-sm font-semibold">
                            <span class="text-ink-2">Progress</span>
                            <span class="text-brand-700">{{ $completed }} of {{ $totalSteps }}</span>
                        </div>
                        <div class="mt-2 h-2.5 overflow-hidden rounded-full bg-brand-100" role="progressbar" aria-label="Profile setup progress"
                            aria-valuemin="0" aria-valuemax="{{ $totalSteps }}" aria-valuenow="{{ $completed }}">
                            <div class="h-full rounded-full bg-gradient-to-r from-brand-400 to-brand-600" style="width: {{ round($completed / $totalSteps * 100) }}%"></div>
                        </div>
                    </div>
                </div>

                <ol class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($checklist as $step)
                        <li @class([
                            'relative flex items-start gap-3.5 rounded-2xl border p-4 transition',
                            'border-line bg-surface-2' => $step['done'],
                            'border-brand-100 bg-white hover:border-brand-300 hover:shadow-soft' => ! $step['done'],
                        ])>
                            @if ($step['done'])
                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-success/15 text-success-ink">
                                    <x-lucide-check class="size-5" aria-hidden="true" />
                                </span>
                            @else
                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                                    <x-dynamic-component :component="'lucide-'.$step['icon']" class="size-[18px]" aria-hidden="true" />
                                </span>
                            @endif
                            <div class="min-w-0">
                                <p @class(['text-[15px] font-semibold', 'text-ink-2 line-through decoration-ink-3' => $step['done'], 'text-ink' => ! $step['done']])>
                                    {{ $step['label'] }}
                                    <span class="sr-only">{{ $step['done'] ? '(done)' : '(to do)' }}</span>
                                </p>
                                @unless ($step['done'])
                                    <p class="mt-0.5 text-sm leading-relaxed text-ink-2">{{ $step['description'] }}</p>
                                    <a href="{{ $step['url'] }}" class="link-arrow mt-2.5 after:absolute after:inset-0 after:rounded-2xl after:content-['']">
                                        {{ $step['action'] }} <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                                    </a>
                                @endunless
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endunless

        {{-- Stats --}}
        <section aria-labelledby="stats-title">
            <h2 id="stats-title" class="sr-only">Your numbers</h2>
            <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
                <x-ui.stat :value="$stats['portfolio']" label="Portfolio Pieces" icon="image" :href="route('profile.show')" />
                <x-ui.stat :value="$stats['activeProjects']" label="Active Projects" icon="folder-kanban" :href="route('projects.mine')" />
                <x-ui.stat :value="$stats['followers']" label="Followers" icon="users" :href="$user->profileUrl()" />
                <x-ui.stat :value="$stats['following']" label="Following" icon="user-plus" :href="route('artists.index')" />
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-3 lg:gap-8">
            <div class="space-y-6 lg:col-span-2 lg:space-y-8">
                {{-- Incoming collaboration requests --}}
                <div x-data="{ count: {{ $incomingRequestCount }} }" x-on:dv-request-handled="count = Math.max(0, count - 1)">
                    <x-dashboard.panel title="Collaboration requests" icon="handshake" heading-id="requests-title"
                        :href="$incomingRequestCount > 0 ? route('projects.mine') : null" link-label="Your projects">
                        <x-slot:badge>
                            <span class="badge badge-brand" x-show="count > 0" aria-live="polite"><span x-text="count">{{ $incomingRequestCount }}</span><span class="sr-only"> pending</span></span>
                        </x-slot:badge>

                        @if ($incomingRequests->isEmpty())
                            <x-ui.empty-state compact icon="inbox" title="No pending requests"
                                description="When someone asks to join one of your projects, you can accept or decline them right here.">
                                <a href="{{ route('projects.mine') }}" class="btn btn-outline btn-sm">Go to my projects</a>
                            </x-ui.empty-state>
                        @else
                            <ul class="space-y-3">
                                @foreach ($incomingRequests as $collaborationRequest)
                                    <x-dashboard.collaboration-request :request="$collaborationRequest" />
                                @endforeach
                            </ul>
                            <p x-show="count === 0" x-cloak class="mt-2 rounded-2xl bg-surface-2 p-4 text-center text-sm font-medium text-ink-2">
                                All caught up — no requests waiting.
                            </p>
                            @if ($incomingRequestCount > $incomingRequests->count())
                                <p class="mt-4 text-sm text-ink-2">
                                    Showing the {{ $incomingRequests->count() }} most recent. Open a project's team page to review the rest.
                                </p>
                            @endif
                        @endif
                    </x-dashboard.panel>
                </div>

                {{-- Activity from people I follow --}}
                <x-dashboard.panel title="Recent activity" icon="activity" heading-id="activity-title"
                    :href="$activity->isNotEmpty() ? route('artists.index') : null" link-label="Find more artists">
                    @if ($activity->isEmpty())
                        <x-ui.empty-state compact icon="activity" title="Your feed is quiet"
                            description="Follow artists to see their updates here — new artwork, projects and commissions.">
                            <a href="{{ route('artists.index') }}" class="btn btn-primary btn-sm">
                                <x-lucide-user-plus class="size-4" aria-hidden="true" /> Discover artists
                            </a>
                        </x-ui.empty-state>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($activity as $event)
                                <x-dashboard.activity-item :event="$event" />
                            @endforeach
                        </ul>
                    @endif
                </x-dashboard.panel>
            </div>

            <aside class="space-y-6 lg:space-y-8" aria-label="Commissions and availability">
                {{-- Commission requests --}}
                <x-dashboard.panel title="Commissions" icon="briefcase" heading-id="commissions-title">
                    <a href="{{ route('commissions.manage') }}" class="group flex items-center justify-between gap-4 rounded-2xl border border-brand-100 bg-gradient-to-br from-brand-50 to-white p-4 transition hover:border-brand-300">
                        <span>
                            <span class="block font-display text-3xl font-extrabold leading-none text-ink">{{ number_format($pendingCommissionCount) }}</span>
                            <span class="mt-1.5 block text-sm font-medium text-ink-2">
                                Pending {{ \Illuminate\Support\Str::plural('request', $pendingCommissionCount) }}
                            </span>
                        </span>
                        <x-lucide-arrow-right class="size-5 text-brand-600 transition group-hover:translate-x-1" aria-hidden="true" />
                    </a>
                    <p class="mt-4 text-sm leading-relaxed text-ink-2">
                        @if ($pendingCommissionCount > 0)
                            Clients are waiting — review briefs and accept or decline in your commission manager.
                        @else
                            No new commission requests. Keep an offering open so clients can find you.
                        @endif
                    </p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('commissions.manage') }}" class="btn btn-outline btn-sm">Manage commissions</a>
                        <a href="{{ route('commissions.create') }}" class="btn btn-ghost btn-sm"><x-lucide-plus class="size-4" aria-hidden="true" /> New offering</a>
                    </div>
                </x-dashboard.panel>

                {{-- Availability summary --}}
                <x-dashboard.panel title="Your availability" icon="calendar-days" heading-id="availability-title">
                    <dl class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-2">Commissions</dt>
                            <dd>
                                <span @class([
                                    'badge',
                                    'badge-success' => $user->profile->commission_status === \App\Enums\CommissionAvailability::Open,
                                    'badge-warning' => $user->profile->commission_status === \App\Enums\CommissionAvailability::Waitlist,
                                    'badge-neutral' => $user->profile->commission_status === \App\Enums\CommissionAvailability::Closed,
                                ])>{{ $user->profile->commission_status?->label() }}</span>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-2">Collaboration</dt>
                            <dd>
                                <span @class([
                                    'badge',
                                    'badge-success' => $user->profile->collaboration_status === \App\Enums\CollaborationStatus::Open,
                                    'badge-neutral' => $user->profile->collaboration_status !== \App\Enums\CollaborationStatus::Open,
                                ])>{{ $user->profile->collaboration_status === \App\Enums\CollaborationStatus::Open ? 'Open to projects' : 'Not looking' }}</span>
                            </dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-2">Profile</dt>
                            <dd>
                                <span @class(['badge', 'badge-brand' => $user->profile->is_public, 'badge-neutral' => ! $user->profile->is_public])>
                                    @if ($user->profile->is_public)
                                        <x-lucide-globe class="size-3" aria-hidden="true" /> Public
                                    @else
                                        <x-lucide-lock class="size-3" aria-hidden="true" /> Private
                                    @endif
                                </span>
                            </dd>
                        </div>
                    </dl>
                    <a href="{{ route('settings.edit') }}#privacy" class="link-arrow mt-5">
                        Change availability <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                    </a>
                </x-dashboard.panel>
            </aside>
        </div>

        {{-- Recommended projects --}}
        <section aria-labelledby="recommended-title">
            <x-ui.section-heading title="Recommended projects" id="recommended-title" :href="route('projects.index')" link-label="Browse projects" />
            @if ($recommendedProjects->isEmpty())
                <x-ui.empty-state compact icon="box" title="No open projects to recommend yet"
                    description="We look for published projects that are recruiting and match your skills. Add skills to your profile or browse everything that's open.">
                    <a href="{{ route('projects.index') }}" class="btn btn-primary btn-sm">Browse projects</a>
                    <a href="{{ route('profile.edit') }}" class="btn btn-outline btn-sm">Add skills</a>
                </x-ui.empty-state>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($recommendedProjects as $project)
                        <x-cards.project :project="$project" />
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Suggested artists --}}
        <section aria-labelledby="suggested-title">
            <x-ui.section-heading title="Artists you might like" id="suggested-title" :href="route('artists.index')" link-label="See all artists" />
            @if ($suggestedArtists->isEmpty())
                <x-ui.empty-state compact icon="users" title="No new artists to suggest"
                    description="You're already following everyone we'd suggest. Explore the community to find more creators.">
                    <a href="{{ route('explore', ['type' => 'artists']) }}" class="btn btn-primary btn-sm">Explore artists</a>
                </x-ui.empty-state>
            @else
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($suggestedArtists as $artist)
                        <x-cards.artist :artist="$artist" />
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
