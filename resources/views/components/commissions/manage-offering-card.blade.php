@props(['offering'])

{{-- An offering on the "My Commissions" page. Expects category + requests_count / active_requests_count / pending_requests_count. --}}
<article {{ $attributes->class('card flex flex-col overflow-hidden') }}>
    <a href="{{ route('commissions.show', $offering) }}" class="group block" tabindex="-1" aria-hidden="true">
        <div class="media-frame aspect-[16/9] bg-surface-2">
            @if ($offering->sampleImageUrl())
                <img src="{{ $offering->sampleImageUrl() }}" alt="" loading="lazy" decoding="async" width="640" height="360">
            @else
                <div class="absolute inset-0 grid place-items-center bg-gradient-to-br from-brand-50 to-brand-100 text-brand-300"><x-lucide-palette class="size-10" /></div>
            @endif
        </div>
    </a>
    <div class="flex flex-1 flex-col p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($offering->category)
                    <p class="text-xs font-semibold uppercase tracking-wider text-brand-700">{{ $offering->category->name }}</p>
                @endif
                <h3 class="mt-1 font-display text-[17px] font-bold leading-snug text-ink">
                    <a href="{{ route('commissions.show', $offering) }}" class="hover:text-brand-700">{{ $offering->title }}</a>
                </h3>
            </div>
            <x-commissions.status-badge :status="$offering->status" class="shrink-0" />
        </div>

        <p class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-ink-2">
            <span class="font-display font-extrabold text-ink">{{ $offering->priceLabel() }}</span>
            <span class="flex items-center gap-1"><x-lucide-clock class="size-4" aria-hidden="true" /> ~{{ $offering->delivery_days }} days</span>
        </p>

        <dl class="mt-4 grid grid-cols-3 gap-2 rounded-2xl bg-surface-2 p-3 text-center">
            <div>
                <dt class="text-[12px] font-medium text-ink-2">Pending</dt>
                <dd class="font-display text-lg font-extrabold text-ink">{{ $offering->pending_requests_count }}</dd>
            </div>
            <div>
                <dt class="text-[12px] font-medium text-ink-2">Active</dt>
                <dd class="font-display text-lg font-extrabold text-ink">{{ $offering->active_requests_count }}</dd>
            </div>
            <div>
                <dt class="text-[12px] font-medium text-ink-2">All time</dt>
                <dd class="font-display text-lg font-extrabold text-ink">{{ $offering->requests_count }}</dd>
            </div>
        </dl>

        <div class="mt-auto flex flex-wrap gap-2 pt-5">
            <a href="{{ route('commissions.edit', $offering) }}" class="btn btn-outline btn-sm"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit<span class="sr-only"> {{ $offering->title }}</span></a>
            <a href="{{ route('commissions.show', $offering) }}" class="btn btn-ghost btn-sm">View page <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
        </div>
    </div>
</article>
