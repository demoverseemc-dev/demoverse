@props(['toc' => [], 'updated' => null])

{{-- Two-column legal document: sticky table of contents + readable prose card. Sections in the slot use matching ids. --}}
<div class="container-dv grid gap-8 pb-20 pt-4 lg:grid-cols-12 lg:gap-12 lg:pb-24">
    <nav class="lg:col-span-3" aria-label="On this page">
        <div class="card p-5 lg:sticky lg:top-24">
            <p class="eyebrow mb-3">On this page</p>
            <ol class="space-y-0.5 text-[14.5px]">
                @foreach ($toc as $anchor => $label)
                    <li>
                        <a href="#{{ $anchor }}" class="flex gap-2 rounded-lg px-2 py-1.5 font-medium text-ink-2 transition-colors hover:bg-brand-50 hover:text-brand-700">
                            <span class="w-5 shrink-0 text-right tabular-nums text-brand-600">{{ $loop->iteration }}.</span>
                            <span>{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ol>
        </div>
    </nav>

    <article class="card p-6 sm:p-10 lg:col-span-9">
        <div class="mb-8 flex flex-col gap-3 rounded-2xl border border-brand-100 bg-lavender p-4 text-[14.5px] leading-relaxed text-ink-2 sm:flex-row sm:items-start">
            <x-lucide-info class="size-5 shrink-0 text-brand-600" aria-hidden="true" />
            <p>
                This page is written in plain language to explain how {{ config('demoverse.brand') }} works. It is provided for information and
                is not legal advice. If you need advice about your own situation, please consult a qualified professional.
                @if ($updated)
                    <span class="mt-1 block font-medium text-ink">Last updated: {{ $updated }}</span>
                @endif
            </p>
        </div>

        <div class="prose-dv max-w-[72ch] text-[16px] [&_h2]:scroll-mt-28 [&_h2]:font-display [&_h2]:tracking-[-0.01em] [&_h2:first-child]:mt-0 [&_strong]:font-semibold">
            {{ $slot }}
        </div>
    </article>
</div>
