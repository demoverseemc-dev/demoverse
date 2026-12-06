{{--
    Public landing page: a five-section "stage" (01 Home · 02 Explore · 03 Projects · 04 Artists · 05 Commissions)
    with ZZZ-inspired directional slides (resources/js/landing.js + resources/css/landing.css — landing only).
    Without JavaScript every section is shown stacked, and every link still points at its real route.
--}}
<x-layouts.landing :sections="$sections">
    <div class="dv-stage" data-landing-stage>
        {{-- Layered diagonal panels that sweep across during a section change. --}}
        <div class="dv-wipe" aria-hidden="true">
            <span class="dv-wipe__panel dv-wipe__panel--1"></span>
            <span class="dv-wipe__panel dv-wipe__panel--2"></span>
            <span class="dv-wipe__panel dv-wipe__panel--3"></span>
        </div>

        {{-- 01 · Home ------------------------------------------------------------------------------- --}}
        {{-- No overflow clipping here: the hero art clips itself, so the Sakuga CTA effects can extend freely. --}}
        <section class="dv-slide hero-surface relative" data-slide="home" aria-labelledby="hero-title">
            <x-marketing.hero-art id="home-hero-art" data-parallax />

            {{-- Subtle floating geometric accents (decorative; hidden on phones and with reduced motion). --}}
            <svg class="dv-float decor left-[46%] top-[18%] hidden size-5 md:block" viewBox="0 0 20 20" aria-hidden="true">
                <path d="M10 1l2 7 7 2-7 2-2 7-2-7-7-2 7-2 2-7Z" fill="currentColor" />
            </svg>
            <svg class="dv-float dv-float--2 decor left-[58%] top-[64%] hidden size-3 md:block" viewBox="0 0 20 20" aria-hidden="true">
                <path d="M10 1l2 7 7 2-7 2-2 7-2-7-7-2 7-2 2-7Z" fill="currentColor" />
            </svg>
            <svg class="dv-float dv-float--3 decor left-[40%] top-[78%] hidden size-4 md:block" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 3 21 19H3L12 3Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
            </svg>

            <div class="container-dv relative pb-24 pt-14 sm:pb-28 sm:pt-20 lg:pb-32 lg:pt-24">
                <div class="max-w-[640px] lg:max-w-[720px]">
                    <p class="eyebrow flex flex-wrap items-center gap-x-3 gap-y-2" data-anim="1">
                        <span>Collaborate <span aria-hidden="true">•</span> Showcase <span aria-hidden="true">•</span> Grow</span>
                        <span class="h-px w-12 bg-gradient-to-r from-brand-400 to-transparent" aria-hidden="true"></span>
                    </p>

                    <h1 id="hero-title" tabindex="-1" class="mt-5 font-display text-[clamp(2.5rem,1.5rem+4vw,4.4rem)] font-extrabold leading-[1.03] tracking-[-0.04em] text-ink focus:outline-none" data-anim="2">
                        <span class="dv-line"><span>Create. Collaborate.</span></span>
                        <span class="dv-line"><span class="text-gradient">Get Discovered.</span></span>
                    </h1>

                    <p class="mt-6 max-w-[34rem] text-[17px] leading-relaxed text-ink-2 sm:text-lg" data-anim="3">
                        A creative hub for animators, game developers, and digital artists to share projects, find teammates, and showcase their work.
                    </p>

                    <div class="mt-9 flex flex-col gap-3 min-[420px]:flex-row min-[420px]:flex-wrap min-[420px]:items-center" data-anim="3">
                        {{-- Slides forward to 03 · Projects (its real route stays one click away there). --}}
                        <x-sk.button size="lg" data-section-link="projects">Explore Projects →</x-sk.button>
                        @auth
                            <x-sk.button variant="secondary" size="lg" data-landing-href="{{ route('dashboard') }}">Go to Dashboard</x-sk.button>
                        @else
                            <x-sk.button variant="secondary" size="lg" data-landing-href="{{ route('register') }}">Join the Community</x-sk.button>
                        @endauth
                    </div>

                    <ul class="mt-10 flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium text-ink-2" aria-label="What you can do" data-anim="4">
                        <li class="flex items-center gap-2"><x-lucide-folder-kanban class="size-4 text-brand-600" aria-hidden="true" /> Share projects</li>
                        <li class="flex items-center gap-2"><x-lucide-handshake class="size-4 text-brand-600" aria-hidden="true" /> Find teammates</li>
                        <li class="flex items-center gap-2"><x-lucide-palette class="size-4 text-brand-600" aria-hidden="true" /> Offer commissions</li>
                    </ul>
                </div>
            </div>

            <x-marketing.curve />
        </section>

        {{-- 02 · Explore ---------------------------------------------------------------------------- --}}
        <section class="dv-slide dv-slide--panel" data-slide="explore" aria-labelledby="explore-title">
            <div class="container-dv relative py-14 sm:py-16 lg:py-20">
                <x-landing.section-header number="02" eyebrow="Explore" title="Find your corner of the community" id="explore-title"
                    cta="Open Explore" :cta-href="route('explore')">
                    Search everything at once, or jump straight into a category — games, animation, illustration, 3D and commissions.
                </x-landing.section-header>

                <form action="{{ route('explore') }}" method="GET" role="search" class="mt-8 flex max-w-2xl items-center gap-3" data-anim="3">
                    <x-sk.input name="q" type="search" label="Search the community" placeholder="Search projects, artists, commissions…" hide-label input-class="sk-search" class="flex-1 [&_.field-error]:hidden" />
                    <x-sk.button type="submit">Search</x-sk.button>
                </form>

                <h3 id="categories-title" class="section-title mt-12 !text-xl" data-anim="4">Browse by Category</h3>
                <ul class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5" data-stagger aria-labelledby="categories-title">
                    @foreach ($categoryTiles as $tile)
                        <li @class(['max-sm:col-span-2' => $loop->last && $loop->count % 2 === 1])>
                            <x-marketing.category-tile
                                :href="$tile['url']"
                                :name="$tile['name']"
                                :icon="$tile['icon']"
                                :meta="$tile['count'] !== null ? trans_choice('{0} No projects yet|{1} 1 project|[2,*] :count projects', $tile['count'], ['count' => $tile['count']]) : $tile['description']" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- 03 · Projects --------------------------------------------------------------------------- --}}
        <section class="dv-slide dv-slide--panel" data-slide="projects" aria-labelledby="projects-title">
            <div class="container-dv relative py-14 sm:py-16 lg:py-20">
                <x-landing.section-header number="03" eyebrow="Featured Projects" title="Teams looking for you" id="projects-title"
                    cta="View all projects" :cta-href="route('projects.index')">
                    Short films, indie games and illustration series that are open to collaborators right now.
                </x-landing.section-header>

                <div class="mt-10">
                    @if ($featuredProjects->isNotEmpty())
                        {{-- A swipeable carousel below 1024px; a three-column grid on desktop. --}}
                        <div class="dv-carousel" data-carousel aria-roledescription="carousel" aria-label="Featured projects">
                            <div class="dv-carousel__track" data-carousel-track data-stagger>
                                @foreach ($featuredProjects as $project)
                                    <div class="min-w-0" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}">
                                        <x-cards.project :project="$project" class="h-full" />
                                    </div>
                                @endforeach
                            </div>
                            <div class="dv-carousel__controls" data-carousel-controls hidden>
                                <p class="dv-carousel__status" data-carousel-status aria-live="polite"></p>
                                <div class="flex gap-2">
                                    <button type="button" class="dv-carousel__btn" data-carousel-prev aria-label="Previous projects">
                                        <x-lucide-arrow-left class="size-4" aria-hidden="true" />
                                    </button>
                                    <button type="button" class="dv-carousel__btn" data-carousel-next aria-label="Next projects">
                                        <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    @else
                        <x-ui.empty-state data-anim="4" icon="folder-kanban" title="No projects to show yet"
                            description="Published projects appear here as soon as creators share them. Start one and invite collaborators to join you.">
                            @auth
                                <a href="{{ route('projects.create') }}" class="btn btn-primary"><x-lucide-plus class="size-4" aria-hidden="true" /> Create a Project</a>
                            @else
                                <a href="{{ route('register') }}" class="btn btn-primary">Join and start a project</a>
                            @endauth
                        </x-ui.empty-state>
                    @endif
                </div>
            </div>
        </section>

        {{-- 04 · Artists ---------------------------------------------------------------------------- --}}
        <section class="dv-slide dv-slide--panel" data-slide="artists" aria-labelledby="artists-title">
            <div class="container-dv relative py-14 sm:py-16 lg:py-20">
                <x-landing.section-header number="04" eyebrow="Artists" title="Meet the creators" id="artists-title"
                    cta="Discover artists" :cta-href="route('artists.index')">
                    Animators, illustrators, game developers and designers sharing their work — follow them, hire them, build with them.
                </x-landing.section-header>

                <div class="mt-10">
                    @if ($featuredArtists->isNotEmpty())
                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger>
                            @foreach ($featuredArtists as $artist)
                                <x-cards.artist :artist="$artist" />
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty-state data-anim="4" icon="users" title="No public artists yet"
                            description="Artist profiles appear here once creators join and make their profile public." />
                    @endif
                </div>
            </div>
        </section>

        {{-- 05 · Commissions ------------------------------------------------------------------------ --}}
        <section class="dv-slide dv-slide--panel" data-slide="commissions" aria-labelledby="commissions-title">
            <div class="container-dv relative py-14 sm:py-16 lg:py-20">
                <x-landing.section-header number="05" eyebrow="Commissions" title="Open for custom work" id="commissions-title"
                    cta="Browse commissions" :cta-href="route('commissions.index')">
                    Request original art, animation and design directly from independent artists.
                </x-landing.section-header>

                <div class="mt-10">
                    @if ($openCommissions->isNotEmpty())
                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-stagger>
                            @foreach ($openCommissions as $offering)
                                <x-cards.commission :offering="$offering" />
                            @endforeach
                        </div>
                    @else
                        <x-ui.empty-state data-anim="4" icon="palette" title="No open commissions right now"
                            description="Artists who open their commission queue will show up here." />
                    @endif
                    <p class="mt-6 flex items-start gap-2 text-sm text-ink-2" data-anim="4">
                        <x-lucide-info class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
                        {{ config('demoverse.brand') }} does not process payments. Prices are indicative — agree on payment directly with the artist.
                    </p>
                </div>
            </div>
        </section>
    </div>

    {{-- Step controls: previous / next section + numbered dots (keyboard and screen-reader friendly links). --}}
    <nav class="dv-steps container-dv" aria-label="Landing sections" data-landing-steps>
        <a href="#" class="dv-steps__btn" data-section-step="prev">
            <x-lucide-arrow-left class="size-4" aria-hidden="true" />
            <span><span class="sr-only">Previous section: </span><span data-step-label></span></span>
        </a>
        <ol class="dv-steps__dots">
            @foreach ($sections as $key => $section)
                <li>
                    <a href="{{ $section['href'] }}" class="dv-steps__dot" data-section-link="{{ $key }}" @if ($loop->first) aria-current="true" @endif>
                        <span class="sr-only">{{ $section['number'] }} {{ $section['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
        <a href="#" class="dv-steps__btn dv-steps__btn--next" data-section-step="next">
            <span><span class="sr-only">Next section: </span><span data-step-label></span></span>
            <x-lucide-arrow-right class="size-4" aria-hidden="true" />
        </a>
    </nav>

    <div class="container-dv pb-20 pt-6 lg:pb-24">
        <x-marketing.cta-banner icon="users" heading-id="community-title"
            :title="'Join the '.config('demoverse.brand').' Community'"
            text="Connect with talented artists and developers, collaborate on exciting projects, and unlock new creative opportunities.">
            @auth
                <x-sk.button class="sk-light" data-landing-href="{{ route('projects.create') }}">Create a Project →</x-sk.button>
            @else
                <x-sk.button class="sk-light" data-landing-href="{{ route('register') }}">Sign Up Today →</x-sk.button>
            @endauth
        </x-marketing.cta-banner>
    </div>
</x-layouts.landing>
