@php
    /** Build the current URL with some filters changed (null/empty removes them). */
    $filterUrl = function (array $changes) use ($filters) {
        $params = array_merge([
            'q' => $filters['q'],
            'category' => $filters['category'],
            'skills' => $filters['skills'],
            'roles' => $filters['roles'],
            'open' => $filters['open'] ? 1 : null,
            'sort' => $filters['sort'] === 'newest' ? null : $filters['sort'],
        ], $changes);

        return route('projects.index', array_filter($params, fn ($value) => $value !== null && $value !== '' && $value !== []));
    };

    $activeCount = ($filters['q'] !== '' ? 1 : 0) + ($activeCategory ? 1 : 0) + count($filters['skills']) + count($filters['roles']) + ($filters['open'] ? 1 : 0);
    $skillNames = $skills->pluck('name', 'slug');
    $roleNames = $creativeRoles->pluck('name', 'slug');
@endphp

<x-layouts.app title="Explore Projects" description="Discover creative projects looking for animators, illustrators, game developers and designers.">
    <div class="space-y-8">
        <header class="relative rounded-[var(--radius-card)] border border-line bg-gradient-to-br from-white via-brand-50/70 to-brand-100/60 px-6 py-8 shadow-soft sm:px-10 sm:py-10">
            <x-ui.decor-mark />
            <div class="relative flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="max-w-2xl">
                    <p class="eyebrow">Discover</p>
                    <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Explore <span class="text-gradient">Projects</span></h1>
                    <p class="mt-3 text-[15px] leading-relaxed text-ink-2">Find a team that needs your skills — animation, games, illustration, 3D and UI/UX — or get inspired by what the community is building.</p>
                </div>
                @auth
                    <x-sk.button :href="route('projects.create')" class="shrink-0">Create Project</x-sk.button>
                @else
                    <x-sk.button :href="route('register')" class="shrink-0">Join to Create</x-sk.button>
                @endauth
            </div>
        </header>

        <div class="lg:grid lg:grid-cols-[280px_minmax(0,1fr)] lg:items-start lg:gap-8">
            {{-- Filters: a disclosure panel on small screens, a sticky sidebar on large screens. --}}
            <aside x-data="{ open: false }" aria-label="Project filters" class="mb-8 lg:sticky lg:top-24 lg:mb-0">
                <button type="button" class="btn btn-outline w-full justify-between lg:hidden" x-on:click="open = !open" :aria-expanded="open.toString()" aria-controls="project-filters">
                    <span class="flex items-center gap-2">
                        <x-lucide-sliders-horizontal class="size-4" aria-hidden="true" />
                        Filters
                        @if ($activeCount > 0)
                            <span class="badge badge-solid !px-2 !py-0">{{ $activeCount }}<span class="sr-only"> active</span></span>
                        @endif
                    </span>
                    <x-lucide-chevron-down class="size-4 transition-transform" ::class="open && 'rotate-180'" aria-hidden="true" />
                </button>

                <form
                    id="project-filters"
                    method="GET"
                    action="{{ route('projects.index') }}"
                    role="search"
                    aria-label="Filter projects"
                    class="card mt-3 hidden space-y-7 p-5 lg:mt-0 lg:block"
                    :class="open && '!block'"
                    x-data="{
                        go() {
                            const params = new URLSearchParams();
                            for (const [key, value] of new FormData(this.$el)) {
                                if (String(value).trim() !== '' && !(key === 'sort' && value === 'newest')) params.append(key, value);
                            }
                            const query = params.toString();
                            window.location.assign(this.$el.action + (query ? '?' + query : ''));
                        },
                    }"
                    x-on:change="if ($event.target.matches('sakuga-radio, sakuga-checkbox')) $el.requestSubmit()"
                    x-on:submit.prevent="go()"
                >
                    <x-sk.input name="q" type="search" label="Search" :value="$filters['q']" placeholder="Title, pitch or description" />

                    <x-sk.radio name="category" label="Category" :options="['' => 'Any category'] + $categories->pluck('name', 'slug')->all()" :value="$filters['category']" />

                    @if ($skills->isNotEmpty())
                        <fieldset>
                            <legend class="field-label">Skills needed</legend>
                            <div class="mt-1 grid gap-2.5">
                                @foreach ($skills as $skill)
                                    <x-sk.checkbox name="skills[]" :value="$skill->slug" :checked="in_array($skill->slug, $filters['skills'], true)">{{ $skill->name }}</x-sk.checkbox>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <fieldset>
                        <legend class="field-label">Creator's role</legend>
                        <div class="mt-1 grid gap-2.5">
                            @foreach ($creativeRoles as $role)
                                <x-sk.checkbox name="roles[]" :value="$role->slug" :checked="in_array($role->slug, $filters['roles'], true)">{{ $role->name }}</x-sk.checkbox>
                            @endforeach
                        </div>
                        <p class="field-hint">Projects started by someone with any of these roles.</p>
                    </fieldset>

                    <fieldset>
                        <legend class="field-label">Availability</legend>
                        <x-sk.checkbox name="open" value="1" :checked="$filters['open']">Open to collaborators only</x-sk.checkbox>
                    </fieldset>

                    <x-sk.radio name="sort" label="Sort by" :options="$sorts" :value="$filters['sort']" />

                    <div class="flex flex-col gap-3 border-t border-line pt-5">
                        <x-sk.button type="submit" block>Apply Filters</x-sk.button>
                        @if ($hasFilters)
                            <a href="{{ route('projects.index') }}" class="btn btn-ghost btn-sm justify-center">Clear all filters</a>
                        @endif
                        <p class="field-hint text-center">Filters apply as you choose them.</p>
                    </div>
                </form>
            </aside>

            <div class="min-w-0 space-y-12">
                @if ($featured->isNotEmpty())
                    <section aria-labelledby="featured-heading">
                        <x-ui.section-heading title="Featured Projects" id="featured-heading" />
                        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($featured as $project)
                                <x-cards.project :project="$project" />
                            @endforeach
                        </div>
                    </section>
                @endif

                <section aria-labelledby="results-heading">
                    <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                        <h2 id="results-heading" class="section-title">{{ $hasFilters ? 'Results' : 'Recently Published' }}</h2>
                        <p class="text-sm font-medium text-ink-2" aria-live="polite">
                            {{ number_format($projects->total()) }} {{ \Illuminate\Support\Str::plural('project', $projects->total()) }}
                        </p>
                    </div>

                    @if ($hasFilters)
                        <ul class="mb-6 flex flex-wrap items-center gap-2" aria-label="Active filters">
                            @if ($filters['q'] !== '')
                                <li><a href="{{ $filterUrl(['q' => null]) }}" class="chip gap-1.5 hover:border-brand-300 hover:bg-brand-50" aria-label="Remove search “{{ $filters['q'] }}”">“{{ \Illuminate\Support\Str::limit($filters['q'], 30) }}” <x-lucide-x class="size-3.5" aria-hidden="true" /></a></li>
                            @endif
                            @if ($activeCategory)
                                <li><a href="{{ $filterUrl(['category' => null]) }}" class="chip gap-1.5 hover:border-brand-300 hover:bg-brand-50" aria-label="Remove category {{ $activeCategory->name }}">{{ $activeCategory->name }} <x-lucide-x class="size-3.5" aria-hidden="true" /></a></li>
                            @endif
                            @foreach ($filters['skills'] as $slug)
                                <li><a href="{{ $filterUrl(['skills' => array_values(array_diff($filters['skills'], [$slug]))]) }}" class="chip gap-1.5 hover:border-brand-300 hover:bg-brand-50" aria-label="Remove skill {{ $skillNames[$slug] ?? $slug }}">{{ $skillNames[$slug] ?? $slug }} <x-lucide-x class="size-3.5" aria-hidden="true" /></a></li>
                            @endforeach
                            @foreach ($filters['roles'] as $slug)
                                <li><a href="{{ $filterUrl(['roles' => array_values(array_diff($filters['roles'], [$slug]))]) }}" class="chip gap-1.5 hover:border-brand-300 hover:bg-brand-50" aria-label="Remove role {{ $roleNames[$slug] ?? $slug }}">Creator: {{ $roleNames[$slug] ?? $slug }} <x-lucide-x class="size-3.5" aria-hidden="true" /></a></li>
                            @endforeach
                            @if ($filters['open'])
                                <li><a href="{{ $filterUrl(['open' => null]) }}" class="chip gap-1.5 hover:border-brand-300 hover:bg-brand-50" aria-label="Remove open to collaborators filter">Open to collaborators <x-lucide-x class="size-3.5" aria-hidden="true" /></a></li>
                            @endif
                            @if ($filters['sort'] !== 'newest')
                                <li><a href="{{ $filterUrl(['sort' => null]) }}" class="chip gap-1.5 hover:border-brand-300 hover:bg-brand-50" aria-label="Reset sort order">Sort: {{ $sorts[$filters['sort']] }} <x-lucide-x class="size-3.5" aria-hidden="true" /></a></li>
                            @endif
                            <li><a href="{{ route('projects.index') }}" class="btn btn-ghost btn-sm">Clear all</a></li>
                        </ul>
                    @endif

                    @if ($projects->isNotEmpty())
                        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                            @foreach ($projects as $project)
                                <x-cards.project :project="$project" />
                            @endforeach
                        </div>
                        {{ $projects->links() }}
                    @elseif ($hasFilters)
                        <x-ui.empty-state icon="search-x" title="No projects match your filters" description="Try a broader search, fewer skills, or another category.">
                            <a href="{{ route('projects.index') }}" class="btn btn-outline">Clear filters</a>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state icon="box" title="No projects published yet" description="Be the first to share a project and start building a team.">
                            @auth
                                <x-sk.button :href="route('projects.create')">Create Project</x-sk.button>
                            @else
                                <x-sk.button :href="route('register')">Join to Create</x-sk.button>
                            @endauth
                        </x-ui.empty-state>
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-layouts.app>
