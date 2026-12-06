<x-layouts.app title="Create a commission offering">
    <div class="mx-auto max-w-5xl">
        <nav aria-label="Breadcrumb" class="mb-6 text-sm text-ink-2">
            <a href="{{ route('commissions.manage', ['tab' => 'offerings']) }}" class="inline-flex items-center gap-1.5 font-medium hover:text-brand-700">
                <x-lucide-arrow-left class="size-4" aria-hidden="true" /> My Commissions
            </a>
        </nav>

        <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Commission marketplace</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Create an offering</h1>
                <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ink-2">Describe a service clients can request from you — a style, a format, a deliverable.</p>
            </div>
        </header>

        <x-commissions.payment-notice class="mb-6" />

        <x-commissions.offering-form :offering="$offering" :categories="$categories" />
    </div>
</x-layouts.app>
