<x-layouts.app :title="$artist->name.' (@'.$artist->username.')'" :description="$profile->headline ?: $profile->bio">
    @php
        $roleSkills = $artist->skills->take(3);
        $availabilityClass = match ($profile->commission_status) {
            \App\Enums\CommissionAvailability::Open => 'badge-success',
            \App\Enums\CommissionAvailability::Waitlist => 'badge-warning',
            default => 'badge-neutral',
        };
        $email = $profile->visibleEmail();
        $socials = $profile->socialLinks();
        $platforms = \App\Models\Profile::SOCIAL_PLATFORMS;
        $viewer = auth()->user();
        $websiteHost = $profile->website_url ? preg_replace('/^www\./', '', (string) parse_url($profile->website_url, PHP_URL_HOST)) : null;
        // Premium profile customization (theme, accent, banner, layout); the standard look otherwise.
        $style = \App\Support\ProfileStyle::for($artist);
        $portfolioGrid = match ($style->layout) {
            'masonry' => 'columns-1 gap-5 sm:columns-2 lg:columns-3 [&>*]:mb-5 [&>*]:break-inside-avoid',
            'compact' => 'grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4',
            default => 'grid gap-5 sm:grid-cols-2 lg:grid-cols-3',
        };
    @endphp

    <div @class(['space-y-6 lg:space-y-8', $style->wrapperClasses()]) @if ($style->wrapperStyle()) style="{{ $style->wrapperStyle() }}" @endif
        data-profile-theme="{{ $style->theme }}" data-portfolio-layout="{{ $style->layout }}"
        x-data="{ followers: {{ $stats['followers'] }} }"
        x-on:follow-changed.window="if ($event.detail.username === @js($artist->username)) followers = $event.detail.followers">

        {{-- Header --}}
        <section class="card relative animate-fade-up" aria-labelledby="artist-name">
            <x-profile.cover :profile="$profile" :profile-style="$style" class="h-36 rounded-t-[var(--radius-card)] sm:h-52 lg:h-60" />

            <div class="px-5 pb-6 sm:px-8 lg:px-10">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:gap-6">
                        <div class="relative -mt-14 w-fit sm:-mt-20">
                            <x-ui.avatar :user="$artist" size="xl" ring class="!ring-[6px]" />
                            @if ($isOwner)
                                <a href="{{ route('profile.edit') }}" class="absolute bottom-1 right-1 grid size-9 place-items-center rounded-full border-2 border-white bg-brand-600 text-white shadow-lift transition-colors hover:bg-brand-700 focus-visible:ring-4 focus-visible:ring-brand-200 sm:bottom-2 sm:right-2" aria-label="Change your profile picture">
                                    <x-lucide-pencil class="size-4" aria-hidden="true" />
                                </a>
                            @endif
                        </div>
                        <div class="min-w-0 sm:pb-1">
                            <h1 id="artist-name" class="flex flex-wrap items-center gap-2 font-display text-2xl font-extrabold tracking-tight text-ink sm:text-[32px]">
                                <span class="break-words">{{ $artist->name }}</span>
                                <x-ui.verified-badge :user="$artist" interactive class="text-[0.85em]" />
                                <x-ui.premium-badge :user="$artist" />
                                <x-ui.demo-badge :user="$artist" />
                            </h1>
                            <p class="mt-0.5 text-[15px] text-ink-2">{{ '@'.$artist->username }}</p>
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:items-center lg:justify-end lg:pb-1">
                        @if ($isOwner)
                            <x-sk.button variant="secondary" :href="route('profile.edit')">
                                <x-lucide-square-pen class="mr-1.5 inline size-[1.05em] align-[-0.15em]" aria-hidden="true" />Edit Profile
                            </x-sk.button>
                            <x-sk.button :href="route('portfolio.create')">
                                <x-lucide-image-plus class="mr-1.5 inline size-[1.05em] align-[-0.15em]" aria-hidden="true" />Add Artwork
                            </x-sk.button>
                        @elseif (! $viewer)
                            <x-sk.button variant="secondary" :href="route('login')">
                                <x-lucide-mail class="mr-1.5 inline size-[1.05em] align-[-0.15em]" aria-hidden="true" />Message
                            </x-sk.button>
                            <x-profile.follow-button :artist="$artist" />
                        @else
                            @if ($canMessage)
                                <form method="POST" action="{{ route('messages.start', $artist) }}" class="contents">
                                    @csrf
                                    <x-sk.button type="submit" variant="secondary" :aria-label="'Message '.$artist->name">
                                        <x-lucide-mail class="mr-1.5 inline size-[1.05em] align-[-0.15em]" aria-hidden="true" />Message
                                    </x-sk.button>
                                </form>
                            @else
                                <div class="flex items-center gap-1">
                                    <x-sk.button variant="secondary" disabled aria-describedby="message-disabled-reason">
                                        <x-lucide-mail class="mr-1.5 inline size-[1.05em] align-[-0.15em]" aria-hidden="true" />Message
                                    </x-sk.button>
                                    <x-sk.tooltip
                                        :text="$viewer->hasVerifiedEmail() ? 'This artist only accepts messages from people they follow' : 'Verify your email address to send messages'"
                                        label="Why can't I message this artist?"
                                    />
                                    <span id="message-disabled-reason" class="sr-only">{{ $viewer->hasVerifiedEmail() ? 'This artist only accepts messages from people they follow' : 'Verify your email address to send messages' }}</span>
                                </div>
                            @endif
                            <x-profile.follow-button :artist="$artist" :following="$isFollowing" />
                        @endif
                    </div>
                </div>

                {{-- Role + top skills --}}
                <ul class="mt-5 flex flex-wrap items-center gap-x-2 gap-y-2" aria-label="Creative roles and top skills">
                    @forelse ($profile->roleNames() as $roleName)
                        <li class="badge badge-solid">{{ $roleName }}</li>
                    @empty
                        <li class="badge badge-solid">Creator</li>
                    @endforelse
                    @foreach ($roleSkills as $skill)
                        <li aria-hidden="true" class="size-1 rounded-full bg-ink-3"></li>
                        <li class="chip !py-1 !text-xs font-semibold">{{ $skill->name }}</li>
                    @endforeach
                </ul>

                @if ($profile->headline)
                    <p class="mt-4 font-display text-[17px] font-semibold text-ink">{{ $profile->headline }}</p>
                @endif
                @if ($profile->bio)
                    <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ink-2">{{ $profile->bio }}</p>
                @elseif ($isOwner)
                    <p class="mt-3 max-w-2xl text-[15px] leading-relaxed text-ink-2">
                        Add a short bio so people know what you create.
                        <a href="{{ route('profile.edit') }}" class="font-semibold text-brand-700 hover:underline">Write your bio</a>
                    </p>
                @endif

                {{-- Stats --}}
                <dl class="mt-6 grid grid-cols-4 divide-x divide-line rounded-2xl border border-line bg-surface-2/60 py-4">
                    <div class="flex flex-col-reverse px-2 text-center sm:px-5 sm:text-left">
                        <dt class="mt-1 text-xs font-medium text-ink-2 sm:text-sm">Portfolio<span class="hidden sm:inline"> Pieces</span></dt>
                        <dd class="font-display text-xl font-extrabold text-ink sm:text-2xl">{{ number_format($stats['portfolio']) }}</dd>
                    </div>
                    <div class="flex flex-col-reverse px-2 text-center sm:px-5 sm:text-left">
                        <dt class="mt-1 text-xs font-medium text-ink-2 sm:text-sm">Projects</dt>
                        <dd class="font-display text-xl font-extrabold text-ink sm:text-2xl">{{ number_format($stats['projects']) }}</dd>
                    </div>
                    <div class="flex flex-col-reverse px-2 text-center sm:px-5 sm:text-left">
                        <dt class="mt-1 text-xs font-medium text-ink-2 sm:text-sm">Followers</dt>
                        <dd class="font-display text-xl font-extrabold text-ink sm:text-2xl" aria-live="polite" x-text="followers.toLocaleString()">{{ number_format($stats['followers']) }}</dd>
                    </div>
                    <div class="flex flex-col-reverse px-2 text-center sm:px-5 sm:text-left">
                        <dt class="mt-1 text-xs font-medium text-ink-2 sm:text-sm">Following</dt>
                        <dd class="font-display text-xl font-extrabold text-ink sm:text-2xl">{{ number_format($stats['following']) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        <div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_320px] xl:gap-8">
            {{-- Tabs + panels --}}
            <div class="min-w-0" id="profile-content">
                <x-sk.tabs group="profile" label="Profile sections" sync-url :tabs="$tabs" :selected="$tab" class="mb-6" />

                {{-- Portfolio --}}
                <section data-tab-panel="profile:portfolio" @if ($tab !== 'portfolio') hidden @endif aria-labelledby="panel-portfolio">
                    <x-ui.section-heading title="Portfolio" id="panel-portfolio">
                        @if ($isOwner && $portfolio->total() > 0)
                            <a href="{{ route('portfolio.create') }}" class="link-arrow shrink-0"><x-lucide-plus class="size-4" aria-hidden="true" /> Add artwork</a>
                        @endif
                    </x-ui.section-heading>

                    @if ($portfolio->isEmpty())
                        @if ($isOwner)
                            <x-ui.empty-state icon="image" title="Your portfolio is empty" description="Upload your first artwork so collaborators and clients can see what you make.">
                                <x-sk.button :href="route('portfolio.create')">Add Artwork</x-sk.button>
                            </x-ui.empty-state>
                        @else
                            <x-ui.empty-state icon="image" title="No artwork yet" :description="$artist->name.' hasn\'t shared any artwork yet. Follow them to see new pieces in your feed.'" />
                        @endif
                    @else
                        <div class="{{ $portfolioGrid }}">
                            @foreach ($portfolio as $item)
                                @if ($style->layout === 'showcase' && $loop->first && $portfolio->onFirstPage())
                                    <x-cards.portfolio-tile :item="$item" frame="aspect-[16/9]" class="sm:col-span-2 lg:col-span-3" />
                                @else
                                    <x-cards.portfolio-tile :item="$item" :frame="$style->layout === 'masonry' ? '' : 'aspect-[4/3]'" />
                                @endif
                            @endforeach
                        </div>
                        @if ($portfolio->hasPages())
                            <div class="mt-8">{{ $portfolio->fragment('profile-content')->links() }}</div>
                        @endif
                    @endif
                </section>

                {{-- Projects --}}
                <section data-tab-panel="profile:projects" @if ($tab !== 'projects') hidden @endif aria-labelledby="panel-projects">
                    <x-ui.section-heading title="Projects" id="panel-projects" />

                    @if ($projects->isEmpty())
                        @if ($isOwner)
                            <x-ui.empty-state icon="box" title="No published projects yet" description="Publish a project to find collaborators, or join a team from the projects board.">
                                <x-sk.button :href="route('projects.create')">Create Project</x-sk.button>
                                <a href="{{ route('projects.index') }}" class="btn btn-outline">Browse projects</a>
                            </x-ui.empty-state>
                        @else
                            <x-ui.empty-state icon="box" title="No public projects yet" :description="$artist->name.' isn\'t part of any public projects right now.'">
                                <a href="{{ route('projects.index') }}" class="btn btn-outline">Browse all projects</a>
                            </x-ui.empty-state>
                        @endif
                    @else
                        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-2 2xl:grid-cols-3">
                            @foreach ($projects as $project)
                                <x-cards.project :project="$project" :pinned="in_array($project->id, $pinnedIds, true)" />
                            @endforeach
                        </div>
                        @if ($projects->hasPages())
                            <div class="mt-8">{{ $projects->fragment('profile-content')->links() }}</div>
                        @endif
                    @endif
                </section>

                {{-- Commissions --}}
                <section data-tab-panel="profile:commissions" @if ($tab !== 'commissions') hidden @endif aria-labelledby="panel-commissions">
                    <x-ui.section-heading title="Commissions" id="panel-commissions" />

                    <div class="mb-6 flex flex-col gap-4 rounded-2xl border border-brand-100 bg-gradient-to-r from-brand-50 to-white p-5 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-start gap-3">
                            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white text-brand-600 shadow-soft ring-1 ring-brand-100">
                                <x-lucide-palette class="size-5" aria-hidden="true" />
                            </span>
                            <div>
                                <p class="flex flex-wrap items-center gap-2 font-display font-bold text-ink">
                                    Commission availability
                                    <span class="badge {{ $availabilityClass }}">{{ $profile->commission_status->label() }}</span>
                                </p>
                                <p class="mt-1 text-sm text-ink-2">
                                    @switch($profile->commission_status)
                                        @case(\App\Enums\CommissionAvailability::Open)
                                            {{ $artist->name }} is accepting new commission requests.
                                            @break
                                        @case(\App\Enums\CommissionAvailability::Waitlist)
                                            {{ $artist->name }} is booked up but taking requests for their waitlist.
                                            @break
                                        @default
                                            {{ $artist->name }} isn't taking new commissions right now.
                                    @endswitch
                                </p>
                            </div>
                        </div>
                        @if ($isOwner)
                            <a href="{{ route('commissions.manage') }}" class="btn btn-outline btn-sm shrink-0"><x-lucide-briefcase class="size-4" aria-hidden="true" /> Manage commissions</a>
                        @endif
                    </div>

                    @if ($offerings->isEmpty())
                        @if ($isOwner)
                            <x-ui.empty-state icon="palette" title="No commission offerings yet" description="List a commission offering with a price range and delivery time so clients can request work.">
                                <x-sk.button :href="route('commissions.create')">Create Offering</x-sk.button>
                            </x-ui.empty-state>
                        @else
                            <x-ui.empty-state icon="palette" title="No commission offerings listed" :description="$artist->name.' hasn\'t listed any commission offerings yet.'">
                                <a href="{{ route('commissions.index') }}" class="btn btn-outline">Browse commissions</a>
                            </x-ui.empty-state>
                        @endif
                    @else
                        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-2 2xl:grid-cols-3">
                            @foreach ($offerings as $offering)
                                <x-cards.commission :offering="$offering" />
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- Activity --}}
                <section data-tab-panel="profile:activity" @if ($tab !== 'activity') hidden @endif aria-labelledby="panel-activity">
                    <x-ui.section-heading title="Recent Activity" id="panel-activity" />

                    @if ($isOwner && ! $artist->settings->show_activity)
                        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-line bg-surface-2 p-4 text-sm text-ink-2" role="note">
                            <x-lucide-eye-off class="mt-0.5 size-5 shrink-0 text-ink-3" aria-hidden="true" />
                            <p>Your activity is hidden from other people. You can change this in <a href="{{ route('settings.edit') }}" class="font-semibold text-brand-700 hover:underline">Settings</a>.</p>
                        </div>
                    @endif

                    @if (! $activityVisible)
                        <x-ui.empty-state icon="lock" title="Activity is private" :description="$artist->name.' has chosen to keep their activity private.'" />
                    @elseif ($activity->isEmpty())
                        <x-ui.empty-state icon="activity" title="No activity yet" :description="$isOwner ? 'Uploading artwork, publishing projects and following artists will show up here.' : 'New artwork, projects and commissions from '.$artist->name.' will appear here.'" />
                    @else
                        <ol class="space-y-3">
                            @foreach ($activity as $event)
                                <x-profile.activity-item :event="$event" />
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>

            {{-- Sidebar --}}
            <aside class="space-y-6" aria-label="About {{ $artist->name }}">
                <div class="card divide-y divide-line p-0">
                    <section class="p-6" aria-labelledby="about-heading">
                        <h2 id="about-heading" class="flex items-center gap-2 font-display text-lg font-bold text-ink">
                            <x-lucide-sparkle class="size-5 text-brand-600" aria-hidden="true" /> About Me
                        </h2>
                        @if ($profile->about)
                            <p class="mt-3 whitespace-pre-line text-[15px] leading-relaxed text-ink-2">{{ $profile->about }}</p>
                        @elseif ($isOwner)
                            <p class="mt-3 text-sm text-ink-2">Tell people about your background, style and what you want to work on. <a href="{{ route('profile.edit') }}" class="font-semibold text-brand-700 hover:underline">Add an about section</a></p>
                        @else
                            <p class="mt-3 text-sm text-ink-2">{{ $artist->name }} hasn't written an about section yet.</p>
                        @endif
                        <p class="mt-4 flex items-center gap-2 text-xs font-medium text-ink-2">
                            <x-lucide-calendar class="size-4 text-ink-3" aria-hidden="true" /> Joined {{ $artist->created_at->format('F Y') }}
                        </p>
                    </section>

                    <section class="p-6" aria-labelledby="roles-heading">
                        <h2 id="roles-heading" class="font-display text-base font-bold text-ink">Creative Roles</h2>
                        @if ($profile->creativeRoles->isNotEmpty())
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($profile->creativeRoles as $role)
                                    <li><a href="{{ route('artists.index', ['roles' => [$role->slug]]) }}" class="badge badge-brand !px-3 !py-1.5 !text-[13px] transition-colors hover:bg-brand-200">{{ $role->name }}</a></li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-sm text-ink-2">No roles listed yet.</p>
                        @endif
                        @php($openToCollab = $profile->collaboration_status === \App\Enums\CollaborationStatus::Open)
                        <p class="mt-4 flex items-center gap-2 text-sm text-ink-2">
                            <span @class(['size-2 rounded-full', 'bg-success' => $openToCollab, 'bg-ink-3' => ! $openToCollab]) aria-hidden="true"></span>
                            {{ $openToCollab ? 'Open to collaborate' : 'Not looking for collaborators right now' }}
                        </p>
                    </section>

                    <section class="p-6" aria-labelledby="skills-heading">
                        <h2 id="skills-heading" class="font-display text-base font-bold text-ink">Skills</h2>
                        @if ($artist->skills->isNotEmpty())
                            <ul class="mt-3 flex flex-wrap gap-2">
                                @foreach ($artist->skills as $skill)
                                    <li><a href="{{ route('artists.index', ['skills' => [$skill->slug]]) }}" class="chip transition-colors hover:border-brand-300 hover:bg-brand-50">{{ $skill->name }}</a></li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-sm text-ink-2">No skills listed yet.</p>
                        @endif
                    </section>

                    @if ($email || $profile->website_url || $profile->location)
                        <section class="p-6" aria-labelledby="contact-heading">
                            <h2 id="contact-heading" class="font-display text-base font-bold text-ink">Contact</h2>
                            <ul class="mt-3 space-y-3 text-sm">
                                @if ($email)
                                    <li class="flex items-center gap-3">
                                        <x-lucide-mail class="size-[18px] shrink-0 text-brand-600" aria-hidden="true" />
                                        <a href="mailto:{{ $email }}" class="truncate font-medium text-ink hover:text-brand-700">{{ $email }}</a>
                                    </li>
                                @endif
                                @if ($profile->website_url)
                                    <li class="flex items-center gap-3">
                                        <x-lucide-globe class="size-[18px] shrink-0 text-brand-600" aria-hidden="true" />
                                        <a href="{{ $profile->website_url }}" target="_blank" rel="noopener noreferrer nofollow" class="truncate font-medium text-ink hover:text-brand-700">
                                            {{ $websiteHost ?: $profile->website_url }}<span class="sr-only"> (opens in a new tab)</span>
                                        </a>
                                    </li>
                                @endif
                                @if ($profile->location)
                                    <li class="flex items-center gap-3 text-ink">
                                        <x-lucide-map-pin class="size-[18px] shrink-0 text-brand-600" aria-hidden="true" />
                                        <span class="font-medium">{{ $profile->location }}</span>
                                    </li>
                                @endif
                            </ul>
                        </section>
                    @endif

                    @if ($socials !== [])
                        <section class="p-6" aria-labelledby="social-heading">
                            <h2 id="social-heading" class="font-display text-base font-bold text-ink">Social</h2>
                            <ul class="mt-3 grid gap-2">
                                @foreach ($socials as $platform => $url)
                                    <li>
                                        <a href="{{ $url }}" target="_blank" rel="noopener noreferrer nofollow" class="flex items-center gap-3 rounded-xl px-2 py-1.5 -mx-2 text-sm font-medium text-ink transition-colors hover:bg-brand-50 hover:text-brand-700">
                                            <x-dynamic-component :component="'lucide-'.$platforms[$platform]['icon']" class="size-[18px] shrink-0 text-brand-600" aria-hidden="true" />
                                            <span class="flex-1">{{ $platforms[$platform]['label'] }}</span>
                                            <x-lucide-external-link class="size-3.5 text-ink-3" aria-hidden="true" />
                                            <span class="sr-only">(opens in a new tab)</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endif

                    <section class="p-6" aria-labelledby="availability-heading">
                        <h2 id="availability-heading" class="font-display text-base font-bold text-ink">Availability</h2>
                        <div class="mt-3 flex flex-wrap gap-2">
                            <span class="badge {{ $availabilityClass }}"><x-lucide-palette class="size-3.5" aria-hidden="true" /> {{ $profile->commission_status->label() }}</span>
                            @if ($profile->collaboration_status === \App\Enums\CollaborationStatus::Open)
                                <span class="badge badge-brand"><x-lucide-handshake class="size-3.5" aria-hidden="true" /> Open to collaborate</span>
                            @endif
                        </div>
                        <a href="{{ route('artists.show', ['user' => $artist, 'tab' => 'commissions']) }}#profile-content" class="link-arrow mt-4">
                            View commissions <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                        </a>
                    </section>
                </div>
            </aside>
        </div>
    </div>
</x-layouts.app>
