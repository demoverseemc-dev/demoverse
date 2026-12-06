<x-layouts.app title="Add artwork">
    <div class="mx-auto max-w-5xl">
        <nav aria-label="Breadcrumb" class="mb-4 text-sm text-ink-2">
            <a href="{{ auth()->user()->profileUrl() }}" class="inline-flex items-center gap-1.5 font-medium hover:text-brand-700">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Back to your profile
            </a>
        </nav>
        <header class="mb-8">
            <p class="eyebrow">Portfolio</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink">Add artwork</h1>
            <p class="mt-2 max-w-xl text-[15px] text-ink-2">Share a finished piece with the community. Public artwork shows on your profile and in your followers' feeds.</p>
        </header>

        <form method="POST" action="{{ route('portfolio.store') }}" data-dv-ajax class="space-y-6" novalidate>
            @csrf
            @include('portfolio.partials.form')

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ auth()->user()->profileUrl() }}" class="btn btn-ghost">Cancel</a>
                <x-sk.button type="submit">Publish Artwork</x-sk.button>
            </div>
        </form>
    </div>
</x-layouts.app>
