<x-layouts.app title="Saved Projects" description="Projects you bookmarked to come back to.">
    <div class="space-y-8">
        <header>
            <p class="eyebrow">Your studio</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Saved Projects</h1>
            <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ink-2">
                Projects you bookmarked. Use the bookmark on any project card to add or remove it.
            </p>
        </header>

        @if ($projects->isEmpty())
            <x-ui.empty-state icon="bookmark" title="Nothing saved yet"
                description="Tap the bookmark on any project to keep it here for later — great for teams you want to join or work that inspires you.">
                <x-sk.button :href="route('projects.index')">Explore Projects</x-sk.button>
            </x-ui.empty-state>
        @else
            <section aria-labelledby="saved-heading">
                <div class="mb-5 flex items-end justify-between gap-4">
                    <h2 id="saved-heading" class="section-title">Your bookmarks</h2>
                    <p class="text-sm font-medium text-ink-2" aria-live="polite">{{ trans_choice(':count project|:count projects', $projects->total()) }}</p>
                </div>
                <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($projects as $project)
                        <x-cards.project :project="$project" />
                    @endforeach
                </div>
                {{ $projects->links() }}
            </section>
        @endif
    </div>
</x-layouts.app>
