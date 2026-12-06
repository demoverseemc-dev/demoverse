<x-layouts.app title="Commissions" description="Commission original artwork, animation and design directly from independent artists.">
    <header class="relative mb-8 rounded-[var(--radius-card)] border border-line bg-gradient-to-br from-white via-white to-brand-50 px-6 py-8 shadow-soft sm:px-10 sm:py-10">
        <x-ui.decor-mark position="right-5 top-2" class="lg:!size-16 !size-16" />
        <div class="relative flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-2xl">
                <p class="eyebrow">Commission marketplace</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Commission <span class="text-gradient">original work</span></h1>
                <p class="mt-3 text-[15px] leading-relaxed text-ink-2">Browse services offered by artists in the community, send a brief, and work together directly.</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-3">
                @auth
                    <a href="{{ route('commissions.manage') }}" class="btn btn-outline"><x-lucide-briefcase class="size-4" aria-hidden="true" /> My Commissions</a>
                    @can('create', \App\Models\CommissionOffering::class)
                        <x-sk.button :href="route('commissions.create')">Offer a Commission</x-sk.button>
                    @endcan
                @else
                    <x-sk.button :href="route('login')">Sign in to offer commissions</x-sk.button>
                @endauth
            </div>
        </div>
        <x-commissions.payment-notice class="relative mt-6" compact />
    </header>

    <div class="grid gap-8 lg:grid-cols-[280px_minmax(0,1fr)]" x-data="{ filtersOpen: false }">
        {{-- Filters --}}
        <aside aria-labelledby="filters-heading">
            <button type="button" class="btn btn-outline w-full justify-center lg:hidden" x-on:click="filtersOpen = !filtersOpen" :aria-expanded="filtersOpen.toString()" aria-controls="commission-filters">
                <x-lucide-sliders-horizontal class="size-4" aria-hidden="true" />
                <span x-text="filtersOpen ? 'Hide filters' : 'Show filters'">Show filters</span>
            </button>

            <form id="commission-filters" method="GET" action="{{ route('commissions.index') }}" role="search"
                class="card mt-4 hidden space-y-6 p-5 lg:sticky lg:top-24 lg:mt-0 lg:block"
                :class="filtersOpen && '!block'"
                x-on:change="if (['SAKUGA-RADIO', 'SAKUGA-CHECKBOX'].includes($event.target.tagName)) $el.requestSubmit()">
                <div class="flex items-center justify-between">
                    <h2 id="filters-heading" class="font-display text-base font-bold text-ink">Filters</h2>
                    @if ($hasFilters)
                        <a href="{{ route('commissions.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Clear all</a>
                    @endif
                </div>

                <x-sk.input name="q" type="search" label="Search" :value="$filters['q']" placeholder="Style, artist, format…" input-class="sk-search" />

                <x-sk.radio name="category" label="Category" :options="['' => 'Any'] + $categories->pluck('name', 'slug')->all()" :value="$filters['category']" />

                <x-sk.checkbox name="open" value="1" :checked="$filters['open']">Open now only</x-sk.checkbox>

                <div>
                    <label for="f-max_price" class="field-label">Max starting price</label>
                    <input id="f-max_price" name="max_price" type="number" inputmode="numeric" min="1" step="1" class="control"
                        value="{{ $filters['max_price'] }}" placeholder="Any" aria-describedby="f-max_price-hint">
                    <p id="f-max_price-hint" class="field-hint">In the offering's own currency.</p>
                </div>

                <x-sk.radio name="sort" label="Sort by" :options="$sorts" :value="$filters['sort']" />

                <button type="submit" class="btn btn-primary w-full justify-center">
                    <x-lucide-filter class="size-4" aria-hidden="true" /> Apply
                </button>
            </form>
        </aside>

        {{-- Results --}}
        <section aria-labelledby="results-heading" class="min-w-0">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h2 id="results-heading" class="section-title">
                    {{ $hasFilters ? 'Matching offerings' : 'All offerings' }}
                </h2>
                <p class="text-sm text-ink-2" aria-live="polite">
                    {{ number_format($offerings->total()) }} {{ \Illuminate\Support\Str::plural('offering', $offerings->total()) }}
                    · sorted by {{ \Illuminate\Support\Str::lower($sorts[$filters['sort']]) }}
                </p>
            </div>

            @if ($hasFilters)
                <ul class="mb-6 flex flex-wrap gap-2" aria-label="Active filters">
                    @if ($filters['q'] !== '')
                        <li><a class="chip gap-1.5 hover:border-brand-300" href="{{ request()->fullUrlWithQuery(['q' => null, 'page' => null]) }}">“{{ $filters['q'] }}” <x-lucide-x class="size-3.5" aria-hidden="true" /><span class="sr-only">Remove search filter</span></a></li>
                    @endif
                    @if ($filters['category'] !== '')
                        <li><a class="chip gap-1.5 hover:border-brand-300" href="{{ request()->fullUrlWithQuery(['category' => null, 'page' => null]) }}">{{ $categories->firstWhere('slug', $filters['category'])?->name }} <x-lucide-x class="size-3.5" aria-hidden="true" /><span class="sr-only">Remove category filter</span></a></li>
                    @endif
                    @if ($filters['open'])
                        <li><a class="chip gap-1.5 hover:border-brand-300" href="{{ request()->fullUrlWithQuery(['open' => null, 'page' => null]) }}">Open now <x-lucide-x class="size-3.5" aria-hidden="true" /><span class="sr-only">Remove open-only filter</span></a></li>
                    @endif
                    @if ($filters['max_price'])
                        <li><a class="chip gap-1.5 hover:border-brand-300" href="{{ request()->fullUrlWithQuery(['max_price' => null, 'page' => null]) }}">From ≤ {{ number_format($filters['max_price']) }} <x-lucide-x class="size-3.5" aria-hidden="true" /><span class="sr-only">Remove price filter</span></a></li>
                    @endif
                </ul>
            @endif

            @if ($offerings->isEmpty())
                @if ($hasFilters)
                    <x-ui.empty-state icon="search-x" title="No offerings match your filters" description="Try a different category, raise the price limit, or include paused offers.">
                        <a href="{{ route('commissions.index') }}" class="btn btn-outline">Clear filters</a>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state icon="palette" title="No commissions offered yet" description="When artists open commission slots they'll appear here. Are you an artist? Be the first to offer one.">
                        @auth
                            <x-sk.button :href="route('commissions.create')">Offer a Commission</x-sk.button>
                        @else
                            <a href="{{ route('register') }}" class="btn btn-primary">Join to offer commissions</a>
                        @endauth
                    </x-ui.empty-state>
                @endif
            @else
                <ul class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($offerings as $offering)
                        <li class="animate-fade-up"><x-cards.commission :offering="$offering" class="h-full" /></li>
                    @endforeach
                </ul>

                {{ $offerings->links() }}
            @endif
        </section>
    </div>
</x-layouts.app>
