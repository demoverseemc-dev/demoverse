<x-layouts.app :title="'Edit '.$item->title">
    <div class="mx-auto max-w-5xl">
        <nav aria-label="Breadcrumb" class="mb-4 text-sm text-ink-2">
            <a href="{{ route('portfolio.show', $item) }}" class="inline-flex items-center gap-1.5 font-medium hover:text-brand-700">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Back to artwork
            </a>
        </nav>
        <header class="mb-8">
            <p class="eyebrow">Portfolio</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink">Edit artwork</h1>
        </header>

        <form method="POST" action="{{ route('portfolio.update', $item) }}" data-dv-ajax class="space-y-6" novalidate>
            @csrf
            @method('PUT')
            @include('portfolio.partials.form')

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-end">
                <a href="{{ route('portfolio.show', $item) }}" class="btn btn-ghost">Cancel</a>
                <x-sk.button type="submit">Save Changes</x-sk.button>
            </div>
        </form>

        <section class="mt-10 flex flex-col gap-4 rounded-[var(--radius-card)] border border-red-200 bg-red-50/50 p-6 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="danger-heading">
            <div>
                <h2 id="danger-heading" class="font-display text-base font-bold text-danger-ink">Delete artwork</h2>
                <p class="mt-1 text-sm text-ink-2">Removes the piece and its image from your portfolio permanently.</p>
            </div>
            <form method="POST" action="{{ route('portfolio.destroy', $item) }}" data-dv-confirm="Delete this artwork?" data-dv-confirm-body="“{{ $item->title }}” will be removed from your portfolio. This can't be undone.">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger"><x-lucide-trash-2 class="size-4" aria-hidden="true" /> Delete artwork</button>
            </form>
        </section>
    </div>
</x-layouts.app>
