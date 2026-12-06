@use('App\Enums\CommissionRequestStatus')
@php
    $activeIncoming = ($incomingCounts['pending'] ?? 0) + ($incomingCounts['accepted'] ?? 0) + ($incomingCounts['in_progress'] ?? 0);
    $openOfferings = $offerings->filter(fn ($offering) => $offering->isOpen())->count();
@endphp

<x-layouts.app title="My Commissions">
    <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="eyebrow">Your studio</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">My Commissions</h1>
            <p class="mt-2 max-w-2xl text-[15px] leading-relaxed text-ink-2">Requests you've received as an artist, requests you've sent as a client, and the services you offer.</p>
        </div>
        @can('create', \App\Models\CommissionOffering::class)
            <x-sk.button :href="route('commissions.create')" class="shrink-0">Create Offering</x-sk.button>
        @endcan
    </header>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat :value="$incomingCounts['pending'] ?? 0" label="Pending requests to review" icon="inbox" :href="route('commissions.manage', ['tab' => 'incoming', 'status' => 'pending'])" />
        <x-ui.stat :value="$activeIncoming" label="Active as artist" icon="brush" />
        <x-ui.stat :value="$outgoing->total()" label="Requests you've sent" icon="send" :href="route('commissions.manage', ['tab' => 'mine'])" />
        <x-ui.stat :value="$openOfferings" label="Open offerings" icon="palette" :href="route('commissions.manage', ['tab' => 'offerings'])" />
    </div>

    @if ($profileClosed)
        <div class="mb-6 flex flex-col gap-3 rounded-2xl border border-warning/30 bg-amber-50 p-4 sm:flex-row sm:items-center sm:justify-between" role="note">
            <p class="flex items-start gap-2.5 text-sm leading-relaxed text-warning-ink">
                <x-lucide-triangle-alert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                <span>Your profile says commissions are <strong>closed</strong>, but you have open offerings. Update your profile so visitors see you're available.</span>
            </p>
            <a href="{{ route('profile.edit') }}" class="btn btn-outline btn-sm shrink-0">Edit profile</a>
        </div>
    @endif

    <x-sk.tabs group="commissions" label="Commission sections" :tabs="$tabs" :selected="$tab" sync-url class="mb-6" />

    {{-- Incoming requests (as artist) --}}
    <section data-tab-panel="commissions:incoming" @if ($tab !== 'incoming') hidden @endif aria-label="Incoming requests">
        <nav aria-label="Filter by status" class="mb-5">
            <ul class="flex flex-wrap gap-2">
                <li>
                    <a href="{{ route('commissions.manage', ['tab' => 'incoming']) }}"
                        @class(['chip gap-1.5 transition-colors', '!border-brand-600 !bg-brand-600 !text-white' => ! $statusFilter, 'hover:border-brand-300' => $statusFilter])
                        @if (! $statusFilter) aria-current="true" @endif>
                        All <span class="tabular-nums opacity-80">{{ array_sum($incomingCounts) }}</span>
                    </a>
                </li>
                @foreach (CommissionRequestStatus::cases() as $status)
                    <li>
                        <a href="{{ route('commissions.manage', ['tab' => 'incoming', 'status' => $status->value]) }}"
                            @class(['chip gap-1.5 transition-colors', '!border-brand-600 !bg-brand-600 !text-white' => $statusFilter === $status, 'hover:border-brand-300' => $statusFilter !== $status])
                            @if ($statusFilter === $status) aria-current="true" @endif>
                            {{ $status->label() }} <span class="tabular-nums opacity-80">{{ $incomingCounts[$status->value] ?? 0 }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($incoming->isEmpty())
            @if ($statusFilter)
                <x-ui.empty-state icon="inbox" :title="'No '.strtolower($statusFilter->label()).' requests'" description="Nothing here with this status right now.">
                    <a href="{{ route('commissions.manage', ['tab' => 'incoming']) }}" class="btn btn-outline">Show all requests</a>
                </x-ui.empty-state>
            @elseif ($offerings->isEmpty())
                <x-ui.empty-state icon="inbox" title="No incoming requests yet" description="Create a commission offering and clients will be able to send you briefs here.">
                    <x-sk.button :href="route('commissions.create')">Create Offering</x-sk.button>
                </x-ui.empty-state>
            @else
                <x-ui.empty-state icon="inbox" title="No incoming requests yet" description="When a client requests one of your offerings, it shows up here and you'll get a notification.">
                    <a href="{{ route('commissions.manage', ['tab' => 'offerings']) }}" class="btn btn-outline">Review your offerings</a>
                </x-ui.empty-state>
            @endif
        @else
            <ul class="card divide-y divide-line overflow-hidden">
                @foreach ($incoming as $request)
                    <x-commissions.request-row :request="$request" perspective="artist" />
                @endforeach
            </ul>
            {{ $incoming->links() }}
        @endif
    </section>

    {{-- My requests (as client) --}}
    <section data-tab-panel="commissions:mine" @if ($tab !== 'mine') hidden @endif aria-label="My requests">
        @if ($outgoing->isEmpty())
            <x-ui.empty-state icon="send" title="You haven't requested a commission yet" description="Find an artist whose style you love and send them a brief — everything stays organised here.">
                <x-sk.button :href="route('commissions.index')">Browse Commissions</x-sk.button>
            </x-ui.empty-state>
        @else
            <ul class="card divide-y divide-line overflow-hidden">
                @foreach ($outgoing as $request)
                    <x-commissions.request-row :request="$request" perspective="client" />
                @endforeach
            </ul>
            {{ $outgoing->links() }}
        @endif
    </section>

    {{-- My offerings --}}
    <section data-tab-panel="commissions:offerings" @if ($tab !== 'offerings') hidden @endif aria-label="My offerings">
        @if ($offerings->isEmpty())
            <x-ui.empty-state icon="palette" title="You don't offer any commissions yet" description="Describe a service — a portrait, an animation loop, a logo — set an indicative price, and start receiving briefs.">
                <x-sk.button :href="route('commissions.create')">Create Offering</x-sk.button>
            </x-ui.empty-state>
        @else
            <ul class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($offerings as $offering)
                    <li><x-commissions.manage-offering-card :offering="$offering" class="h-full" /></li>
                @endforeach
            </ul>
        @endif
    </section>
</x-layouts.app>
