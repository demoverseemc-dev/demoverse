@php
    $actionLabels = [
        'premium.granted' => 'Granted Premium',
        'premium.extended' => 'Extended Premium',
        'premium.revoked' => 'Revoked Premium',
        'admin.granted' => 'Granted admin access',
        'admin.revoked' => 'Removed admin access',
        'verification.approved' => 'Approved verification',
        'verification.rejected' => 'Declined verification',
        'verification.granted' => 'Granted verification',
        'verification.revoked' => 'Removed verification',
    ];
@endphp

<x-layouts.app title="Admin · Premium">
    <div class="space-y-8">
        <header>
            <p class="eyebrow">Admin</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Premium</h1>
            <p class="mt-2 text-[15px] text-ink-2">Members, payments and every administrative change. All actions here are recorded in the audit log.</p>
            <x-admin.section-nav current="premium" class="mt-4" />
        </header>

        {{-- Stats --}}
        <section aria-label="Premium overview" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat :value="$stats['active']" label="Active Premium members" icon="gem" />
            <x-ui.stat :value="$stats['expired']" label="Expired or revoked" icon="history" />
            <x-ui.stat :value="$stats['revenue_month']" label="Revenue this month" icon="wallet" />
            <x-ui.stat :value="$stats['revenue_year']" label="Revenue this year" icon="receipt" />
        </section>
        <p class="-mt-4 flex flex-wrap gap-x-6 gap-y-1 text-sm text-ink-2">
            <span>Monthly plan: <strong class="text-ink">{{ $stats['monthly_plan']['total'] }}</strong> from {{ number_format($stats['monthly_plan']['count']) }} {{ \Illuminate\Support\Str::plural('payment', $stats['monthly_plan']['count']) }}</span>
            <span>Yearly plan: <strong class="text-ink">{{ $stats['yearly_plan']['total'] }}</strong> from {{ number_format($stats['yearly_plan']['count']) }} {{ \Illuminate\Support\Str::plural('payment', $stats['yearly_plan']['count']) }}</span>
            <span>Canceled, still active: <strong class="text-ink">{{ number_format($stats['canceled']) }}</strong></span>
            <span>Open checkouts: <strong class="text-ink">{{ number_format($stats['pending']) }}</strong></span>
            <span>Storage used site-wide: <strong class="text-ink">{{ $stats['storage_total'] }}</strong></span>
        </p>

        {{-- Search + tabs --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <nav aria-label="Admin sections" class="flex gap-1 overflow-x-auto rounded-full border border-line bg-white p-1 shadow-soft">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.premium.index', array_filter(['tab' => $key, 'q' => $search ?: null])) }}" @if ($tab === $key) aria-current="page" @endif
                        @class(['shrink-0 rounded-full px-4 py-1.5 text-sm font-semibold', 'bg-brand-600 text-white' => $tab === $key, 'text-ink-2 hover:text-ink' => $tab !== $key])>{{ $label }}</a>
                @endforeach
            </nav>
            @if ($tab !== 'audit')
                <form method="GET" action="{{ route('admin.premium.index') }}" role="search" class="flex w-full gap-2 lg:max-w-md">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <label for="admin-search" class="sr-only">Search members</label>
                    <input id="admin-search" name="q" value="{{ $search }}" type="search" class="control" placeholder="{{ $tab === 'payments' ? 'Reference, name, @username or email' : 'Name, @username or email' }}">
                    @if ($tab === 'members')
                        <label for="admin-status" class="sr-only">Status</label>
                        <select id="admin-status" name="status" class="control !w-auto">
                            <option value="all" @selected($filter === 'all')>All</option>
                            <option value="active" @selected($filter === 'active')>Active</option>
                            <option value="expired" @selected($filter === 'expired')>Expired</option>
                        </select>
                    @endif
                    <button type="submit" class="btn btn-outline shrink-0"><x-lucide-search class="size-4" aria-hidden="true" /> Search</button>
                </form>
            @endif
        </div>

        {{-- Members --}}
        @if ($tab === 'members')
            <section aria-label="Members" class="card overflow-hidden">
                @if ($members->isEmpty())
                    <p class="px-6 py-10 text-center text-sm text-ink-2">{{ $search !== '' ? 'No members match “'.$search.'”.' : 'No Premium members yet. Search for anyone by name to grant Premium.' }}</p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($members as $member)
                            @php
                                $used = (int) ($member->storage_used ?? 0);
                                $limit = \App\Support\Entitlements::for($member)->storageLimit();
                            @endphp
                            <li x-data="{ open: false }" class="p-4 sm:px-6">
                                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                                    <div class="flex min-w-0 flex-1 items-center gap-3">
                                        <x-ui.avatar :user="$member" size="sm" />
                                        <div class="min-w-0">
                                            <p class="flex items-center gap-1.5 truncate font-semibold text-ink">
                                                <a href="{{ $member->profileUrl() }}" class="truncate hover:text-brand-700">{{ $member->name }}</a>
                                                <x-ui.premium-badge :user="$member" />
                                            </p>
                                            <p class="truncate text-sm text-ink-2">{{ '@'.$member->username }} · {{ $member->email }}</p>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:w-[360px]">
                                        <p class="text-ink-2">Status</p>
                                        <p class="font-semibold text-ink">
                                            @if ($member->isPremium())
                                                {{ $member->subscription?->status === \App\Enums\SubscriptionStatus::Canceled ? 'Canceled · ends' : 'Active · until' }} {{ $member->premium_expires_at->format('M j, Y') }}
                                            @elseif ($member->subscription)
                                                {{ $member->subscription->status->label() }}
                                            @else
                                                Free
                                            @endif
                                        </p>
                                        <p class="text-ink-2">Storage</p>
                                        <p @class(['font-semibold', 'text-danger-ink' => $used > $limit, 'text-ink' => $used <= $limit])>{{ \App\Support\Entitlements::bytes($used) }} / {{ \App\Support\Entitlements::bytes($limit) }}</p>
                                    </div>
                                    <button type="button" class="btn btn-outline btn-sm shrink-0" x-on:click="open = ! open" :aria-expanded="open ? 'true' : 'false'" aria-controls="manage-{{ $member->id }}">
                                        <x-lucide-settings class="size-4" aria-hidden="true" /> Manage
                                    </button>
                                </div>

                                <div id="manage-{{ $member->id }}" x-show="open" x-cloak class="mt-4 grid gap-4 rounded-2xl border border-line bg-surface-2/50 p-4 md:grid-cols-2">
                                    @if (auth()->user()->is($member))
                                        <p class="text-sm text-ink-2 md:col-span-2">Another admin has to change your own Premium.</p>
                                    @else
                                        <form method="POST" action="{{ route('admin.premium.grant', $member) }}" data-dv-ajax x-on:dv:success="setTimeout(() => window.location.reload(), 900)" class="space-y-3">
                                            @csrf
                                            <h3 class="font-semibold text-ink">{{ $member->isPremium() ? 'Extend Premium' : 'Grant Premium' }}</h3>
                                            <div class="grid grid-cols-[110px_minmax(0,1fr)] gap-3">
                                                <div>
                                                    <label for="days-{{ $member->id }}" class="field-label">Days</label>
                                                    <input id="days-{{ $member->id }}" name="days" type="number" min="1" max="{{ $maxDays }}" value="30" class="control" required>
                                                </div>
                                                <div>
                                                    <label for="grant-reason-{{ $member->id }}" class="field-label">Reason</label>
                                                    <input id="grant-reason-{{ $member->id }}" name="reason" type="text" maxlength="200" class="control" placeholder="e.g. Contest prize" required>
                                                </div>
                                            </div>
                                            <p class="text-sm text-danger-ink" data-error-for="days"></p>
                                            <p class="text-sm text-danger-ink" data-error-for="reason"></p>
                                            <button type="submit" class="btn btn-primary btn-sm"><x-lucide-gem class="size-4" aria-hidden="true" /> {{ $member->isPremium() ? 'Extend' : 'Grant' }}</button>
                                        </form>

                                        @if ($member->isPremium())
                                            <form method="POST" action="{{ route('admin.premium.revoke', $member) }}" data-dv-ajax
                                                data-dv-confirm="Revoke Premium from {{ '@'.$member->username }}?" data-dv-confirm-body="Premium ends immediately. Their projects and files are kept." data-dv-confirm-label="Revoke"
                                                x-on:dv:success="setTimeout(() => window.location.reload(), 900)" class="space-y-3">
                                                @csrf
                                                <h3 class="font-semibold text-ink">Revoke Premium</h3>
                                                <div>
                                                    <label for="revoke-reason-{{ $member->id }}" class="field-label">Reason</label>
                                                    <input id="revoke-reason-{{ $member->id }}" name="reason" type="text" maxlength="200" class="control" placeholder="e.g. Chargeback" required>
                                                </div>
                                                <p class="text-sm text-danger-ink" data-error-for="reason"></p>
                                                <button type="submit" class="btn btn-danger-ghost btn-sm"><x-lucide-circle-x class="size-4" aria-hidden="true" /> Revoke</button>
                                            </form>
                                        @endif
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
            @if ($members->hasPages())
                <div>{{ $members->links() }}</div>
            @endif
        @endif

        {{-- Payments --}}
        @if ($tab === 'payments')
            <section aria-label="Payments" class="card overflow-x-auto">
                @if ($payments->isEmpty())
                    <p class="px-6 py-10 text-center text-sm text-ink-2">No payments{{ $search !== '' ? ' match “'.$search.'”' : ' yet' }}.</p>
                @else
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-surface-2/70 text-xs uppercase tracking-wide text-ink-2">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Date</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Plan</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Amount</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Method</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Reference</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($payments as $payment)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ ($payment->paid_at ?? $payment->created_at)->format('M j, Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ $payment->user?->name ?? 'Deleted account' }}<span class="block text-xs text-ink-2">{{ $payment->user ? '@'.$payment->user->username : '' }}</span></td>
                                    <td class="px-4 py-3">{{ $payment->interval->label() }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-semibold text-ink">{{ $payment->formattedAmount() }}</td>
                                    <td class="px-4 py-3">{{ $payment->methodLabel() }}</td>
                                    <td class="px-4 py-3">
                                        <span class="badge {{ $payment->status->badge() }}">{{ $payment->status->label() }}</span>
                                        @if ($payment->failure_reason)
                                            <span class="mt-1 block max-w-[220px] text-xs text-ink-2">{{ $payment->failure_reason }}</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs text-ink-2">{{ $payment->payment_reference }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
            @if ($payments->hasPages())
                <div>{{ $payments->links() }}</div>
            @endif
        @endif

        {{-- Audit log --}}
        @if ($tab === 'audit')
            <section aria-label="Audit log" class="card overflow-x-auto">
                @if ($audit->isEmpty())
                    <p class="px-6 py-10 text-center text-sm text-ink-2">No administrative actions yet.</p>
                @else
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="bg-surface-2/70 text-xs uppercase tracking-wide text-ink-2">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">When</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Admin</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Action</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($audit as $entry)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ $entry->created_at?->format('M j, Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ $entry->admin ? '@'.$entry->admin->username : 'Console' }}</td>
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $actionLabels[$entry->action] ?? $entry->action }}</td>
                                    <td class="px-4 py-3">{{ $entry->target ? '@'.$entry->target->username : '—' }}</td>
                                    <td class="px-4 py-3 text-ink-2">
                                        @foreach ((array) $entry->details as $key => $value)
                                            @if (filled($value))
                                                <span class="block"><span class="text-xs uppercase tracking-wide">{{ str_replace('_', ' ', $key) }}:</span> {{ is_scalar($value) ? $value : json_encode($value) }}</span>
                                            @endif
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
            @if ($audit->hasPages())
                <div>{{ $audit->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
