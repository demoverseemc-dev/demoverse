@php
    $sectionMeta = [
        'projects' => ['title' => 'Projects', 'icon' => 'box', 'noun' => 'project', 'grid' => 'sm:grid-cols-2 lg:grid-cols-3'],
        'artists' => ['title' => 'Artists', 'icon' => 'users', 'noun' => 'artist', 'grid' => 'sm:grid-cols-2 lg:grid-cols-3'],
        'commissions' => ['title' => 'Commissions', 'icon' => 'palette', 'noun' => 'commission', 'grid' => 'sm:grid-cols-2 lg:grid-cols-3'],
    ];
    $chipUrl = fn (?string $slug) => route('explore', array_filter(['q' => $q, 'category' => $slug, 'type' => $type !== 'all' ? $type : null]));
    $filtered = $q !== '' || $category;
@endphp

<x-layouts.app title="Explore" description="Search projects, artists and commission offerings across the community.">
    <div class="space-y-8">
        {{-- Header + search --}}
        <header class="relative rounded-[var(--radius-card)] border border-brand-100 bg-gradient-to-br from-white via-brand-50 to-brand-100 px-6 py-8 shadow-soft sm:px-10 sm:py-10">
            <x-ui.decor-mark />
            <div class="relative max-w-3xl">
                <p class="eyebrow !text-brand-700">Discover</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    Explore the <span class="text-gradient">community</span>
                </h1>
                <p class="mt-2 text-[15px] leading-relaxed text-ink-2 sm:text-base">
                    Find projects looking for teammates, artists to follow and commissions to request — all in one place.
                </p>

                <form method="GET" action="{{ route('explore') }}" role="search" class="mt-6 space-y-5"
                    x-data
                    x-on:change="if ($event.target.tagName === 'SAKUGA-RADIO') { setTimeout(() => $el.requestSubmit(), document.documentElement.classList.contains('dv-reduce-motion') ? 0 : 260) }">
                    @if ($category)
                        <input type="hidden" name="category" value="{{ $category->slug }}">
                    @endif
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                        <x-sk.input name="q" type="search" label="Search projects, artists and commissions" hide-label
                            placeholder="Try “pixel art”, “rigging” or an artist's name" :value="$q" class="flex-1" />
                        <button type="submit" class="btn btn-primary shrink-0 sm:mt-0.5">
                            <x-lucide-search class="size-4" aria-hidden="true" /> Search
                        </button>
                    </div>
                    <x-sk.radio name="type" label="Show" :options="$types" :value="$type" inline />
                    <noscript><p class="text-sm text-ink-2">Press Search to apply the type filter.</p></noscript>
                </form>
            </div>
        </header>

        {{-- Category chips --}}
        <nav aria-label="Categories" class="-mx-4 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0">
            <ul class="flex gap-2 sm:flex-wrap">
                <li class="shrink-0">
                    <a href="{{ $chipUrl(null) }}" @if (! $category) aria-current="page" @endif
                        @class([
                            'inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition focus-visible:ring-4 focus-visible:ring-brand-200',
                            'border-brand-600 bg-brand-600 text-white shadow-soft' => ! $category,
                            'border-line bg-white text-ink-2 hover:border-brand-300 hover:text-brand-700' => $category,
                        ])>
                        <x-lucide-layout-grid class="size-4" aria-hidden="true" /> All
                    </a>
                </li>
                @foreach ($categories as $chip)
                    @php($active = $category?->is($chip))
                    <li class="shrink-0">
                        <a href="{{ $chipUrl($chip->slug) }}" @if ($active) aria-current="page" @endif
                            @class([
                                'inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold transition focus-visible:ring-4 focus-visible:ring-brand-200',
                                'border-brand-600 bg-brand-600 text-white shadow-soft' => $active,
                                'border-line bg-white text-ink-2 hover:border-brand-300 hover:text-brand-700' => ! $active,
                            ])>
                            <x-dynamic-component :component="'lucide-'.$chip->icon" class="size-4" aria-hidden="true" /> {{ $chip->name }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Active filter summary --}}
        <div class="flex flex-wrap items-center justify-between gap-3" aria-live="polite">
            <p class="text-sm text-ink-2">
                @if ($type === 'all')
                    @php($grandTotal = collect($sections)->sum('total'))
                    <span class="font-semibold text-ink">{{ number_format($grandTotal) }}</span> {{ \Illuminate\Support\Str::plural('result', $grandTotal) }}
                @else
                    <span class="font-semibold text-ink">{{ number_format($results->total()) }}</span> {{ \Illuminate\Support\Str::plural($sectionMeta[$type]['noun'], $results->total()) }}
                @endif
                @if ($q !== '')
                    for <span class="font-semibold text-ink">“{{ $q }}”</span>
                @endif
                @if ($category)
                    in <span class="font-semibold text-ink">{{ $category->name }}</span>
                @endif
            </p>
            @if ($filtered)
                <a href="{{ route('explore', $type !== 'all' ? ['type' => $type] : []) }}" class="btn btn-ghost btn-sm">
                    <x-lucide-x class="size-4" aria-hidden="true" /> Clear filters
                </a>
            @endif
        </div>

        @if ($category && in_array($type, ['all', 'artists'], true))
            <p class="flex items-start gap-2.5 rounded-2xl border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-900">
                <x-lucide-info class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
                <span>Artists are matched to <strong>{{ $category->name }}</strong> by the public artwork in their portfolio.</span>
            </p>
        @endif

        @if (! $hasResults)
            <x-ui.empty-state icon="search-x" :title="$q !== '' ? 'Nothing matches “'.$q.'”' : 'Nothing here yet'"
                description="Try a shorter or different keyword, pick another category, or switch the type to All. New work is shared every day.">
                @if ($q !== '')
                    <a href="{{ route('explore', array_filter(['category' => $category?->slug, 'type' => $type !== 'all' ? $type : null])) }}" class="btn btn-outline btn-sm">Clear search</a>
                @endif
                @if ($filtered)
                    <a href="{{ route('explore') }}" class="btn btn-outline btn-sm">Reset all filters</a>
                @endif
                <a href="{{ route('projects.index') }}" class="btn btn-primary btn-sm">Browse all projects</a>
                <a href="{{ route('artists.index') }}" class="btn btn-ghost btn-sm">Meet the artists</a>
            </x-ui.empty-state>
        @elseif ($type === 'all')
            @foreach ($sections as $key => $section)
                <section aria-labelledby="explore-{{ $key }}">
                    <x-ui.section-heading :title="$sectionMeta[$key]['title']" :id="'explore-'.$key"
                        :href="$section['total'] > 0 ? $viewAll[$key] : null"
                        :link-label="'View all '.number_format($section['total'])" />
                    @if ($section['items']->isEmpty())
                        <x-ui.empty-state compact :icon="$sectionMeta[$key]['icon']" :title="'No matching '.\Illuminate\Support\Str::plural($sectionMeta[$key]['noun'])"
                            description="Adjust your search or category to see more." />
                    @else
                        <div class="grid gap-5 {{ $sectionMeta[$key]['grid'] }}">
                            @foreach ($section['items'] as $item)
                                @if ($key === 'projects')
                                    <x-cards.project :project="$item" />
                                @elseif ($key === 'artists')
                                    <x-cards.artist :artist="$item" />
                                @else
                                    <x-cards.commission :offering="$item" />
                                @endif
                            @endforeach
                        </div>
                    @endif
                </section>
            @endforeach
        @else
            <section aria-labelledby="explore-results">
                <x-ui.section-heading :title="$sectionMeta[$type]['title']" id="explore-results" :href="$viewAll[$type]" :link-label="'Open '.\Illuminate\Support\Str::lower($sectionMeta[$type]['title']).' page'" />
                <div class="grid gap-5 {{ $sectionMeta[$type]['grid'] }}">
                    @foreach ($results as $item)
                        @if ($type === 'projects')
                            <x-cards.project :project="$item" />
                        @elseif ($type === 'artists')
                            <x-cards.artist :artist="$item" />
                        @else
                            <x-cards.commission :offering="$item" />
                        @endif
                    @endforeach
                </div>
                <div class="mt-8">
                    {{ $results->links() }}
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
