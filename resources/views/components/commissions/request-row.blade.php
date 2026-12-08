@props(['request', 'perspective' => 'artist'])

{{--
    One commission request in a "My Commissions" list.
    perspective="artist" shows the client (expects client.profile, offering); "client" shows the artist (artist.profile, offering).
--}}
@php
    $person = $perspective === 'artist' ? $request->client : $request->artist;
    $currency = $request->offering?->currency ?? 'USD';
@endphp

<li {{ $attributes->class('group relative flex flex-col gap-4 p-5 transition-colors hover:bg-brand-50/40 sm:flex-row sm:items-start sm:gap-5 sm:p-6') }}>
    <x-ui.avatar :user="$person" size="md" />
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <p class="font-display text-[15px] font-bold text-ink">
                <a href="{{ route('commission-requests.show', $request) }}" class="after:absolute after:inset-0 after:content-[''] focus-visible:outline-none">
                    {{ $request->offering?->title ?? 'Commission' }}
                </a>
            </p>
            <x-commissions.status-badge :status="$request->status" />
        </div>
        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-sm text-ink-2">
            <span>{{ $perspective === 'artist' ? 'From' : 'With' }}</span>
            <span class="font-semibold text-ink">{{ $person->name }}</span>
            <x-ui.verified-badge :user="$person" />
            <x-ui.premium-badge :user="$person" />
            <x-ui.demo-badge :user="$person" />
            <span aria-hidden="true">·</span>
            <time datetime="{{ $request->created_at->toIso8601String() }}">{{ $request->created_at->diffForHumans() }}</time>
        </p>
        <p class="mt-2.5 line-clamp-2 text-[15px] leading-relaxed text-ink">{{ \Illuminate\Support\Str::limit($request->brief, 220) }}</p>
        <dl class="mt-3 flex flex-wrap gap-x-5 gap-y-1.5 text-[13px] text-ink-2">
            <div class="flex items-center gap-1.5">
                <dt><x-lucide-wallet class="size-4 text-ink-3" aria-hidden="true" /><span class="sr-only">Budget</span></dt>
                <dd>{{ $request->budget_cents ? \App\Models\CommissionOffering::formatMoney($request->budget_cents, $currency) : 'No budget given' }}</dd>
            </div>
            <div class="flex items-center gap-1.5">
                <dt><x-lucide-calendar-clock class="size-4 text-ink-3" aria-hidden="true" /><span class="sr-only">Deadline</span></dt>
                <dd>{{ $request->deadline ? 'Due '.$request->deadline->format('M j, Y') : 'Flexible deadline' }}</dd>
            </div>
        </dl>
    </div>
    <span class="hidden shrink-0 items-center gap-1 self-center text-sm font-semibold text-brand-700 sm:inline-flex" aria-hidden="true">
        View <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-0.5" />
    </span>
</li>
