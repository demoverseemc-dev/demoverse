<x-layouts.app title="Admin · Verification">
    <div class="space-y-8">
        <header>
            <p class="eyebrow">Admin</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Verification</h1>
            <p class="mt-2 text-[15px] text-ink-2">Review verification requests and manage verified badges. Premium never verifies an account; only admins can. Every decision is recorded in the audit log.</p>
            <x-admin.section-nav current="verification" class="mt-4" />
        </header>

        <section aria-label="Verification overview" class="grid gap-4 sm:grid-cols-3">
            <x-ui.stat :value="number_format($stats['pending'])" label="Requests in review" icon="clock" />
            <x-ui.stat :value="number_format($stats['creators'])" label="Verified creators (blue)" icon="badge-check" />
            <x-ui.stat :value="number_format($stats['organizations'])" label="Verified organizations (gold)" icon="building-2" />
        </section>

        {{-- Tabs + search --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <nav aria-label="Verification sections" class="flex gap-1 overflow-x-auto rounded-full border border-line bg-white p-1 shadow-soft">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('admin.verification.index', array_filter(['tab' => $key, 'q' => $search ?: null])) }}" @if ($tab === $key) aria-current="page" @endif
                        @class(['shrink-0 rounded-full px-4 py-1.5 text-sm font-semibold', 'bg-brand-600 text-white' => $tab === $key, 'text-ink-2 hover:text-ink' => $tab !== $key])>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" action="{{ route('admin.verification.index') }}" role="search" class="flex w-full gap-2 lg:max-w-md">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <label for="verification-search" class="sr-only">Search members</label>
                <input id="verification-search" name="q" value="{{ $search }}" type="search" class="control" placeholder="Name, @username or email">
                <button type="submit" class="btn btn-outline shrink-0"><x-lucide-search class="size-4" aria-hidden="true" /> Search</button>
            </form>
        </div>

        {{-- In review --}}
        @if ($tab === 'pending')
            <section aria-label="Requests in review" class="space-y-4">
                @forelse ($pending as $application)
                    @php($member = $application->user)
                    <article class="card p-5 sm:p-6" data-verification-request="{{ $application->id }}">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="flex min-w-0 items-start gap-3">
                                <x-ui.avatar :user="$member" size="md" />
                                <div class="min-w-0">
                                    <p class="flex flex-wrap items-center gap-2 font-semibold text-ink">
                                        <a href="{{ $member->profileUrl() }}" class="hover:text-brand-700">{{ $member->name }}</a>
                                        <x-ui.premium-badge :user="$member" />
                                        <span @class(['badge', 'badge-brand' => $application->type === \App\Enums\VerificationType::Creator, 'badge-warning' => $application->type === \App\Enums\VerificationType::Organization])>{{ $application->type->label() }}</span>
                                    </p>
                                    <p class="text-sm text-ink-2">{{ '@'.$member->username }} · {{ $member->email }} · joined {{ $member->created_at->format('M Y') }}</p>
                                    <p class="mt-0.5 text-xs text-ink-3">Requested {{ $application->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                        </div>

                        <dl class="mt-5 grid gap-x-8 gap-y-3 text-sm sm:grid-cols-2">
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-3">Name to verify</dt><dd class="mt-0.5 text-ink">{{ $application->display_name }}</dd></div>
                            <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-3">Category</dt><dd class="mt-0.5 text-ink">{{ $application->category }}</dd></div>
                            <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-ink-3">Why</dt><dd class="mt-0.5 whitespace-pre-line text-ink">{{ $application->reason }}</dd></div>
                            <div class="sm:col-span-2">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-ink-3">Links</dt>
                                <dd class="mt-1 space-y-1">
                                    @foreach ((array) $application->links as $link)
                                        <a href="{{ $link }}" target="_blank" rel="noopener noreferrer nofollow" class="flex items-center gap-1.5 break-all text-brand-700 hover:underline">
                                            <x-lucide-external-link class="size-3.5 shrink-0" aria-hidden="true" /> {{ $link }}
                                        </a>
                                    @endforeach
                                </dd>
                            </div>
                            @if ($application->contact_email)
                                <div><dt class="text-xs font-semibold uppercase tracking-wide text-ink-3">Contact email</dt><dd class="mt-0.5 text-ink">{{ $application->contact_email }}</dd></div>
                            @endif
                        </dl>

                        @if (auth()->user()->is($member))
                            <p class="mt-5 rounded-xl bg-surface-2 px-4 py-3 text-sm text-ink-2">This is your own request. Another admin has to review it.</p>
                        @else
                            <div class="mt-5 grid gap-4 border-t border-line pt-5 md:grid-cols-2">
                                <form method="POST" action="{{ route('admin.verification.approve', $application) }}" data-dv-ajax x-data x-on:dv:success="setTimeout(() => window.location.reload(), 900)" class="space-y-3">
                                    @csrf
                                    <label for="approve-note-{{ $application->id }}" class="field-label">Note to the member (optional)</label>
                                    <input id="approve-note-{{ $application->id }}" name="note" type="text" maxlength="500" class="control" placeholder="e.g. Welcome aboard!">
                                    <p class="text-sm text-danger-ink" data-error-for="note"></p>
                                    <button type="submit" class="btn btn-primary btn-sm">
                                        <x-lucide-badge-check class="size-4" aria-hidden="true" /> Approve as {{ \Illuminate\Support\Str::lower($application->type->label()) }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.verification.reject', $application) }}" data-dv-ajax x-data x-on:dv:success="setTimeout(() => window.location.reload(), 900)" class="space-y-3">
                                    @csrf
                                    <label for="reject-note-{{ $application->id }}" class="field-label">Reason for declining</label>
                                    <input id="reject-note-{{ $application->id }}" name="note" type="text" maxlength="500" class="control" placeholder="Shown to the member" required>
                                    <p class="text-sm text-danger-ink" data-error-for="note"></p>
                                    <button type="submit" class="btn btn-danger-ghost btn-sm"><x-lucide-circle-x class="size-4" aria-hidden="true" /> Decline</button>
                                </form>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="card px-6 py-10 text-center text-sm text-ink-2">
                        {{ $search !== '' ? 'No requests match “'.$search.'”.' : 'No requests waiting for review.' }}
                    </div>
                @endforelse
            </section>
            @if ($pending->hasPages())
                <div>{{ $pending->links() }}</div>
            @endif
        @endif

        {{-- Verified accounts (+ verify someone directly) --}}
        @if ($tab === 'verified')
            @if ($search !== '' && $people->isNotEmpty())
                <section aria-label="Verify an account directly" class="card overflow-hidden">
                    <h2 class="border-b border-line px-6 py-4 font-display text-lg font-bold text-ink">Not verified yet</h2>
                    <ul class="divide-y divide-line">
                        @foreach ($people as $person)
                            @include('admin.partials.verification-account', ['member' => $person])
                        @endforeach
                    </ul>
                </section>
            @endif

            <section aria-label="Verified accounts" class="card overflow-hidden">
                @if ($verified->isEmpty())
                    <p class="px-6 py-10 text-center text-sm text-ink-2">
                        {{ $search !== '' ? 'No verified accounts match “'.$search.'”.' : 'No verified accounts yet. Search for anyone by name to verify them directly.' }}
                    </p>
                @else
                    <ul class="divide-y divide-line">
                        @foreach ($verified as $member)
                            @include('admin.partials.verification-account', ['member' => $member])
                        @endforeach
                    </ul>
                @endif
            </section>
            @if ($verified->hasPages())
                <div>{{ $verified->links() }}</div>
            @endif
        @endif

        {{-- Decided requests --}}
        @if ($tab === 'history')
            <section aria-label="Decided requests" class="card overflow-x-auto">
                @if ($history->isEmpty())
                    <p class="px-6 py-10 text-center text-sm text-ink-2">No decided requests{{ $search !== '' ? ' match “'.$search.'”' : ' yet' }}.</p>
                @else
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead class="bg-surface-2/70 text-xs uppercase tracking-wide text-ink-2">
                            <tr>
                                <th scope="col" class="px-4 py-3 font-semibold">Decided</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Member</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Type</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Reviewer</th>
                                <th scope="col" class="px-4 py-3 font-semibold">Note</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($history as $application)
                                <tr>
                                    <td class="whitespace-nowrap px-4 py-3">{{ ($application->reviewed_at ?? $application->updated_at)->format('M j, Y H:i') }}</td>
                                    <td class="px-4 py-3">{{ $application->user?->name ?? 'Deleted account' }}<span class="block text-xs text-ink-2">{{ $application->user ? '@'.$application->user->username : '' }}</span></td>
                                    <td class="px-4 py-3">{{ $application->type->label() }}</td>
                                    <td class="px-4 py-3"><span class="badge {{ $application->status->badge() }}">{{ $application->status->label() }}</span></td>
                                    <td class="px-4 py-3">{{ $application->reviewer ? '@'.$application->reviewer->username : '—' }}</td>
                                    <td class="max-w-[280px] px-4 py-3 text-ink-2">{{ $application->decision_note ?: '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
            @if ($history->hasPages())
                <div>{{ $history->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts.app>
