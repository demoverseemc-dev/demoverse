@php
    /** @var \App\Support\Entitlements $entitlements */
    $isPremium = $entitlements->isPremium();
    $isCanceled = $subscription?->status === \App\Enums\SubscriptionStatus::Canceled && $isPremium;
    $storagePercent = $entitlements->storagePercent();
    $overStorage = $entitlements->isOverStorage();
    $daysLeft = $isPremium ? max(1, (int) ceil(now()->diffInHours($user->premium_expires_at) / 24)) : 0;
@endphp

<x-dashboard.settings-section anchor="premium" icon="gem" title="Premium"
    description="Your plan, storage, renewals and payment history.">
    {{-- Plan --}}
    <div @class([
        'relative overflow-hidden rounded-2xl p-5 sm:p-6',
        'dv-premium-gradient text-white' => $isPremium,
        'border border-line bg-surface-2/60' => ! $isPremium,
    ])>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <p @class(['eyebrow', '!text-white/80' => $isPremium, '!text-brand-700' => ! $isPremium])>Current plan</p>
                <p class="mt-1.5 flex items-center gap-2 font-display text-2xl font-extrabold">
                    {{ $entitlements->planLabel() }}
                    @if ($isPremium)
                        <x-ui.premium-badge :user="$user" />
                    @endif
                </p>
                @if ($isPremium)
                    <dl class="mt-3 grid gap-x-8 gap-y-1.5 text-[14.5px] sm:grid-cols-2">
                        @if ($subscription?->started_at)
                            <div class="flex gap-1.5"><dt class="text-white/75">Member since</dt><dd class="font-semibold">{{ $subscription->started_at->format('M j, Y') }}</dd></div>
                        @endif
                        <div class="flex gap-1.5">
                            <dt class="text-white/75">{{ $isCanceled ? 'Ends on' : 'Renew by' }}</dt>
                            <dd class="font-semibold">{{ $user->premium_expires_at->format('M j, Y') }}</dd>
                        </div>
                        @if ($subscription?->interval)
                            <div class="flex gap-1.5"><dt class="text-white/75">Billing</dt><dd class="font-semibold">{{ $subscription->interval->label() }}</dd></div>
                        @endif
                        <div class="flex gap-1.5"><dt class="text-white/75">Time left</dt><dd class="font-semibold">{{ $daysLeft }} {{ \Illuminate\Support\Str::plural('day', $daysLeft) }}</dd></div>
                    </dl>
                    @if ($isCanceled)
                        <p class="mt-3 rounded-xl bg-white/15 px-3 py-2 text-sm">You canceled Premium. You keep every benefit until {{ $user->premium_expires_at->format('F j, Y') }}, then move to Free — nothing is deleted.</p>
                    @endif
                @else
                    <p class="mt-2 max-w-xl text-[15px] leading-relaxed text-ink-2">
                        @if ($subscription && $subscription->expires_at)
                            Your Premium ended on {{ $subscription->expires_at->format('F j, Y') }}. Your projects, files and pins are all kept — renew to switch Premium features back on.
                        @else
                            Get {{ \App\Support\Entitlements::premiumStorageLabel() }} of storage, up to {{ config('premium.plans.premium.pinned_projects') }} pinned projects, advanced analytics and the Premium badge.
                        @endif
                    </p>
                @endif
            </div>

            <div class="flex shrink-0 flex-wrap gap-2">
                @if ($isPremium)
                    <a href="{{ route('premium.show') }}#plans" class="btn btn-sm bg-white text-brand-800 hover:bg-brand-50"><x-lucide-refresh-cw class="size-4" aria-hidden="true" /> Renew early</a>
                @else
                    <x-sk.button :href="route('premium.show').'#plans'" size="sm">{{ $subscription ? 'Renew Premium' : 'Upgrade to Premium' }}</x-sk.button>
                @endif
            </div>
        </div>
    </div>

    {{-- Storage --}}
    <div class="mt-6">
        <div class="flex items-baseline justify-between gap-3">
            <h3 class="eyebrow !text-brand-700">Storage</h3>
            <p class="text-sm text-ink-2">
                <span class="font-semibold text-ink">{{ \App\Support\Entitlements::bytes($entitlements->storageUsed()) }}</span>
                of {{ \App\Support\Entitlements::bytes($entitlements->storageLimit()) }} used
            </p>
        </div>
        <div class="mt-2.5 h-3 overflow-hidden rounded-full bg-surface-2 ring-1 ring-line" role="meter" aria-label="Storage used"
            aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $storagePercent }}" aria-valuetext="{{ $storagePercent }}% of your storage used">
            <div @class(['h-full rounded-full', 'bg-red-500' => $overStorage || $storagePercent >= 95, 'bg-amber-500' => ! $overStorage && $storagePercent >= 80 && $storagePercent < 95, 'dv-premium-gradient' => $storagePercent < 80])
                style="width: {{ max($storagePercent, $entitlements->storageUsed() > 0 ? 2 : 0) }}%"></div>
        </div>
        @if ($overStorage)
            <p class="mt-2.5 flex items-start gap-2 text-sm text-danger-ink">
                <x-lucide-triangle-alert class="mt-0.5 size-4 shrink-0" aria-hidden="true" />
                You're using more than the {{ $entitlements->planLabel() }} plan allows. Everything you've uploaded stays online, but new uploads are paused until you free up space or renew Premium.
            </p>
        @else
            <p class="mt-2 text-sm text-ink-2">Counts your profile pictures, covers, artwork, project and commission images.</p>
        @endif
    </div>

    {{-- Renewal & payment options --}}
    <div class="mt-7 grid gap-4 md:grid-cols-2">
        <div class="rounded-2xl border border-line p-4">
            <h3 class="flex items-center gap-2 font-semibold text-ink"><x-lucide-calendar-clock class="size-4 text-brand-600" aria-hidden="true" /> Renewal</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-2">
                Payments are never taken automatically. We remind you {{ collect(config('premium.reminder_days'))->implode(', ', ' and ') }} days before Premium ends, and renewing adds time on top of what you have left.
            </p>
            @if ($isPremium && ! $isCanceled)
                <x-sk.button variant="secondary" size="sm" class="mt-3" :action="route('settings.premium.cancel')" data-reload
                    confirm="Cancel Premium?" data-confirm-body="You keep all Premium benefits until {{ $user->premium_expires_at->format('F j, Y') }}. After that you move to Free; your projects and files are never deleted." data-confirm-label="Cancel Premium">
                    Cancel Premium
                </x-sk.button>
            @elseif ($isCanceled)
                <x-sk.button size="sm" class="mt-3" :action="route('settings.premium.resume')" data-reload>Keep Premium</x-sk.button>
            @endif
        </div>
        <div class="rounded-2xl border border-line p-4">
            <h3 class="flex items-center gap-2 font-semibold text-ink"><x-lucide-wallet class="size-4 text-brand-600" aria-hidden="true" /> Payment options</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-2">
                Pay with GCash, Maya or a debit/credit card on PayMongo's secure checkout. You choose the method each time you pay;
                {{ config('demoverse.brand') }} never sees or stores your card or wallet details.
            </p>
        </div>
    </div>

    {{-- History --}}
    <div class="mt-7">
        <h3 class="eyebrow !text-brand-700">Payment history</h3>
        @if ($payments->isEmpty())
            <p class="mt-3 rounded-2xl border border-dashed border-line px-4 py-5 text-center text-sm text-ink-2">No payments yet.</p>
        @else
            <div class="mt-3 overflow-x-auto rounded-2xl border border-line">
                <table class="w-full min-w-[560px] text-left text-sm">
                    <thead class="bg-surface-2/70 text-xs uppercase tracking-wide text-ink-2">
                        <tr>
                            <th scope="col" class="px-4 py-2.5 font-semibold">Date</th>
                            <th scope="col" class="px-4 py-2.5 font-semibold">Plan</th>
                            <th scope="col" class="px-4 py-2.5 font-semibold">Amount</th>
                            <th scope="col" class="px-4 py-2.5 font-semibold">Method</th>
                            <th scope="col" class="px-4 py-2.5 font-semibold">Status</th>
                            <th scope="col" class="px-4 py-2.5 font-semibold">Reference</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($payments as $payment)
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ ($payment->paid_at ?? $payment->created_at)->format('M j, Y') }}</td>
                                <td class="px-4 py-3">Premium · {{ $payment->interval->label() }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold text-ink">{{ $payment->formattedAmount() }}</td>
                                <td class="px-4 py-3">{{ $payment->methodLabel() }}</td>
                                <td class="px-4 py-3"><span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span></td>
                                <td class="px-4 py-3 font-mono text-xs text-ink-2">{{ $payment->payment_reference }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-dashboard.settings-section>
