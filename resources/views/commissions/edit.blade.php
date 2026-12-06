<x-layouts.app :title="'Edit '.$offering->title">
    <div class="mx-auto max-w-5xl">
        <nav aria-label="Breadcrumb" class="mb-6 text-sm text-ink-2">
            <a href="{{ route('commissions.show', $offering) }}" class="inline-flex items-center gap-1.5 font-medium hover:text-brand-700">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Back to offering
            </a>
        </nav>

        <header class="mb-8">
            <p class="eyebrow">Edit offering</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">{{ $offering->title }}</h1>
            <p class="mt-2 flex items-center gap-2 text-[15px] text-ink-2">Currently <x-commissions.status-badge :status="$offering->status" /></p>
        </header>

        <x-commissions.payment-notice class="mb-6" />

        <x-commissions.offering-form :offering="$offering" :categories="$categories" />
    </div>
</x-layouts.app>
