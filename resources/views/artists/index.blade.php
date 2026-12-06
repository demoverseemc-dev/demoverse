<x-layouts.app title="Artists" description="Discover animators, illustrators, game developers and designers to follow, hire or collaborate with.">
    <div class="space-y-8">
        <header class="relative rounded-[var(--radius-card)] border border-brand-100 bg-gradient-to-br from-white via-brand-50 to-brand-100 px-6 py-8 sm:px-10 sm:py-10">
            <x-ui.decor-mark variant="slabs" />
            <p class="eyebrow relative">Artist discovery</p>
            <h1 class="relative mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Find your next <span class="text-gradient">collaborator</span></h1>
            <p class="relative mt-3 max-w-2xl text-[15px] leading-relaxed text-ink-2 sm:text-base">
                Browse animators, illustrators, game developers and designers. Follow the work you love, commission a piece, or team up on a project.
            </p>
        </header>

        <div class="grid gap-8 lg:grid-cols-[280px_minmax(0,1fr)]" x-data="{ filtersOpen: false }">
            {{-- Filters --}}
            <aside aria-labelledby="filters-heading">
                <button type="button" class="btn btn-outline w-full justify-between lg:hidden" x-on:click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen" aria-controls="artist-filters">
                    <span class="flex items-center gap-2"><x-lucide-sliders-horizontal class="size-4" aria-hidden="true" /> Filters
                        @if ($activeFilters > 0)
                            <span class="badge badge-solid !py-0">{{ $activeFilters }}</span>
                        @endif
                    </span>
                    <x-lucide-chevron-down class="size-4 transition-transform" ::class="filtersOpen && 'rotate-180'" aria-hidden="true" />
                </button>

                <form
                    id="artist-filters"
                    method="GET"
                    action="{{ route('artists.index') }}"
                    role="search"
                    class="card mt-3 space-y-6 p-5 max-lg:hidden lg:sticky lg:top-24 lg:mt-0"
                    :class="filtersOpen ? '!block' : ''"
                    x-data="{
                        timer: null,
                        autoSubmit() {
                            clearTimeout(this.timer);
                            this.timer = setTimeout(() => this.$el.requestSubmit(), 450);
                        },
                    }"
                    x-on:change="autoSubmit()"
                >
                    <div class="flex items-center justify-between">
                        <h2 id="filters-heading" class="font-display text-base font-bold text-ink">Filters</h2>
                        @if ($activeFilters > 0)
                            <a href="{{ route('artists.index', $filters['sort'] !== 'newest' ? ['sort' => $filters['sort']] : []) }}" class="text-sm font-semibold text-brand-700 hover:underline">Clear all</a>
                        @endif
                    </div>

                    <x-sk.input name="q" type="search" label="Search" :value="$filters['q']" placeholder="Name, username or style" hint="Searches names, usernames, headlines and bios." />

                    <fieldset>
                        <legend class="field-label">Creative roles</legend>
                        <div class="grid gap-2.5">
                            @foreach ($roles as $role)
                                <x-sk.checkbox name="roles[]" :value="$role->slug" :checked="in_array($role->slug, $filters['roles'], true)">{{ $role->name }}</x-sk.checkbox>
                            @endforeach
                        </div>
                        <p class="field-hint">Shows artists with any of the selected roles.</p>
                    </fieldset>

                    @if ($skills->isNotEmpty())
                        <fieldset>
                            <legend class="field-label">Skills</legend>
                            <div class="grid gap-2.5">
                                @foreach ($skills as $skill)
                                    <x-sk.checkbox name="skills[]" :value="$skill->slug" :checked="in_array($skill->slug, $filters['skills'], true)">{{ $skill->name }}</x-sk.checkbox>
                                @endforeach
                            </div>
                            <p class="field-hint">Shows artists with any of the selected skills.</p>
                        </fieldset>
                    @endif

                    <fieldset>
                        <legend class="field-label">Availability</legend>
                        <div class="grid gap-2.5">
                            <x-sk.checkbox name="commissions" value="1" :checked="$filters['commissions']">Open for commissions</x-sk.checkbox>
                            <x-sk.checkbox name="collab" value="1" :checked="$filters['collab']">Open to collaborate</x-sk.checkbox>
                        </div>
                    </fieldset>

                    <x-sk.radio name="sort" label="Sort by" :options="$sorts" :value="$filters['sort']" />

                    <x-sk.button type="submit" block>Apply Filters</x-sk.button>
                </form>
            </aside>

            {{-- Results --}}
            <section aria-labelledby="results-heading" class="min-w-0">
                <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                    <h2 id="results-heading" class="section-title">
                        {{ number_format($artists->total()) }} {{ Str::plural('artist', $artists->total()) }}
                    </h2>
                    <p class="text-sm text-ink-2" aria-live="polite">
                        Sorted by <span class="font-semibold text-ink">{{ strtolower($sorts[$filters['sort']]) }}</span>
                        @if ($artists->total() > 0)
                            · showing {{ $artists->firstItem() }}–{{ $artists->lastItem() }}
                        @endif
                    </p>
                </div>

                @if ($artists->isEmpty())
                    @if ($activeFilters > 0)
                        <x-ui.empty-state icon="search" title="No artists match these filters" description="Try removing a skill or role, or searching for a different name.">
                            <a href="{{ route('artists.index') }}" class="btn btn-outline">Clear filters</a>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state icon="users" title="No artists yet" description="Be one of the first creators here: complete your profile and share your work.">
                            @auth
                                <x-sk.button :href="route('profile.edit')">Complete Your Profile</x-sk.button>
                            @else
                                <x-sk.button :href="route('register')">Join the Community</x-sk.button>
                            @endauth
                        </x-ui.empty-state>
                    @endif
                @else
                    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($artists as $artist)
                            <x-cards.artist :artist="$artist" />
                        @endforeach
                    </div>

                    @if ($artists->hasPages())
                        <div class="mt-10">{{ $artists->links() }}</div>
                    @endif
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
