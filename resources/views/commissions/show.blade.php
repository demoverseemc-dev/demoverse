@php
    $artist = $offering->artist;
    $user = auth()->user();
@endphp

<x-layouts.app :title="$offering->title" :description="\Illuminate\Support\Str::limit($offering->description, 155)">
    <nav aria-label="Breadcrumb" class="mb-6">
        <ol class="flex flex-wrap items-center gap-1.5 text-sm text-ink-2">
            <li><a href="{{ route('commissions.index') }}" class="font-medium hover:text-brand-700">Commissions</a></li>
            @if ($offering->category)
                <li aria-hidden="true"><x-lucide-chevron-right class="size-4 text-ink-3" /></li>
                <li><a href="{{ route('commissions.index', ['category' => $offering->category->slug]) }}" class="font-medium hover:text-brand-700">{{ $offering->category->name }}</a></li>
            @endif
            <li aria-hidden="true"><x-lucide-chevron-right class="size-4 text-ink-3" /></li>
            <li aria-current="page" class="max-w-[40ch] truncate text-ink">{{ $offering->title }}</li>
        </ol>
    </nav>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_360px]">
        {{-- Main column --}}
        <div class="min-w-0 space-y-8">
            <div class="card overflow-hidden">
                <div class="media-frame aspect-[16/10] bg-surface-2">
                    @if ($offering->sampleImageUrl())
                        <img src="{{ $offering->sampleImageUrl() }}" alt="Sample artwork for {{ $offering->title }}" width="1200" height="750" decoding="async">
                    @else
                        <div class="absolute inset-0 grid place-items-center bg-gradient-to-br from-brand-50 to-brand-100 text-brand-300">
                            <x-lucide-palette class="size-16" aria-hidden="true" />
                        </div>
                    @endif
                </div>

                <div class="p-6 sm:p-8">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($offering->category)
                            <span class="badge badge-brand">{{ $offering->category->name }}</span>
                        @endif
                        <x-commissions.status-badge :status="$offering->status" />
                    </div>
                    <h1 class="mt-3 font-display text-3xl font-extrabold leading-tight tracking-tight text-ink sm:text-4xl">{{ $offering->title }}</h1>

                    <h2 class="mt-8 text-sm font-semibold uppercase tracking-wider text-ink-2">About this commission</h2>
                    <div class="prose-dv mt-3 text-[15px] leading-relaxed text-ink">{!! nl2br(e($offering->description)) !!}</div>
                </div>
            </div>

            {{-- Request area --}}
            <section id="request" class="card scroll-mt-24 p-6 sm:p-8" aria-labelledby="request-heading">
                @if ($isOwner)
                    <h2 id="request-heading" class="font-display text-xl font-bold text-ink">This is your offering</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">
                        Clients see a request form here.
                        @if ($requestCounts['active'] > 0)
                            You have <strong class="text-ink">{{ $requestCounts['active'] }} active {{ \Illuminate\Support\Str::plural('request', $requestCounts['active']) }}</strong> for it.
                        @else
                            There are no active requests for it right now.
                        @endif
                    </p>
                    @if ($offering->status === \App\Enums\OfferingStatus::Closed)
                        <p class="mt-3 flex items-start gap-2 rounded-xl bg-surface-2 p-3 text-sm text-ink-2"><x-lucide-lock class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> It's closed, so only you can see this page. Set it to Open to list it in the marketplace.</p>
                    @elseif ($offering->status === \App\Enums\OfferingStatus::Paused)
                        <p class="mt-3 flex items-start gap-2 rounded-xl bg-surface-2 p-3 text-sm text-ink-2"><x-lucide-hourglass class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> It's paused: clients can see it but can't send new requests.</p>
                    @endif
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('commissions.manage', ['tab' => 'incoming']) }}" class="btn btn-outline"><x-lucide-inbox class="size-4" aria-hidden="true" /> View incoming requests</a>
                        <a href="{{ route('commissions.edit', $offering) }}" class="btn btn-ghost"><x-lucide-pencil class="size-4" aria-hidden="true" /> Edit offering</a>
                    </div>
                @elseif ($activeRequest)
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="request-heading" class="font-display text-xl font-bold text-ink">You've requested this commission</h2>
                            <p class="mt-1.5 flex flex-wrap items-center gap-2 text-[15px] text-ink-2">
                                Sent {{ $activeRequest->created_at->diffForHumans() }} · <x-commissions.status-badge :status="$activeRequest->status" />
                            </p>
                        </div>
                        <x-sk.button :href="route('commission-requests.show', $activeRequest)">View Request</x-sk.button>
                    </div>
                @elseif ($canRequest)
                    <h2 id="request-heading" class="font-display text-xl font-bold text-ink">Request this commission</h2>
                    <p class="mt-1.5 text-[15px] text-ink-2">Tell {{ $artist->name }} what you have in mind. They'll review it and reply here.</p>
                    <x-commissions.payment-notice class="mt-5" />

                    <form method="POST" action="{{ route('commission-requests.store', $offering) }}" data-dv-ajax data-dv-reset class="mt-6 space-y-6" novalidate>
                        @csrf
                        <x-form.textarea name="brief" label="Your brief" rows="7" maxlength="3000" required
                            placeholder="Describe the subject, style, size or format, references you like, and how you'll use the piece…"
                            hint="20–3,000 characters. Share links to references if you have them." />

                        <div class="grid gap-6 sm:grid-cols-2">
                            <div>
                                <label for="f-budget" class="field-label">Budget <span class="font-normal text-ink-2">(optional, {{ $offering->currency }})</span></label>
                                <div class="relative">
                                    <input id="f-budget" name="budget" type="number" inputmode="numeric" min="1" step="1" class="control pr-14" placeholder="{{ intdiv($offering->price_min_cents, 100) }}"
                                        value="{{ old('budget') }}" aria-describedby="f-budget-hint">
                                    <span class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-sm font-semibold text-ink-2" aria-hidden="true">{{ $offering->currency }}</span>
                                </div>
                                <p id="f-budget-hint" class="field-hint">Indicative: {{ $offering->priceLabel() }}</p>
                                <p class="field-error" data-error-for="budget" role="alert">@error('budget'){{ $message }}@enderror</p>
                            </div>
                            <div>
                                <label for="f-deadline" class="field-label">Deadline <span class="font-normal text-ink-2">(optional)</span></label>
                                <input id="f-deadline" name="deadline" type="date" class="control" min="{{ now()->addDay()->toDateString() }}" value="{{ old('deadline') }}" aria-describedby="f-deadline-hint">
                                <p id="f-deadline-hint" class="field-hint">Typical delivery is about {{ $offering->delivery_days }} days.</p>
                                <p class="field-error" data-error-for="deadline" role="alert">@error('deadline'){{ $message }}@enderror</p>
                            </div>
                        </div>

                        <fieldset>
                            <legend class="field-label">Options</legend>
                            <div class="mt-1 grid gap-3 sm:grid-cols-2">
                                @foreach (\App\Models\CommissionRequest::OPTIONS as $key => $label)
                                    <x-sk.checkbox name="options[]" :value="$key" :checked="in_array($key, (array) old('options', []), true)">{{ $label }}</x-sk.checkbox>
                                @endforeach
                            </div>
                            <p class="field-error" data-error-for="options" role="alert">@error('options'){{ $message }}@enderror</p>
                        </fieldset>

                        <div class="rounded-2xl border border-line bg-surface-2 p-4">
                            <x-sk.checkbox name="acknowledge" value="1">I understand payments are arranged directly with the artist</x-sk.checkbox>
                            <p class="field-error" data-error-for="acknowledge" role="alert">@error('acknowledge'){{ $message }}@enderror</p>
                        </div>

                        <div class="flex justify-end">
                            <x-sk.button type="submit">Submit Commission</x-sk.button>
                        </div>
                    </form>
                @elseif (! $user)
                    <div class="flex flex-col items-start gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="request-heading" class="font-display text-xl font-bold text-ink">Sign in to request this commission</h2>
                            <p class="mt-1.5 text-[15px] text-ink-2">Create a free account to send a brief to {{ $artist->name }} and track it in one place.</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap gap-3">
                            <a href="{{ route('register') }}" class="btn btn-outline">Create account</a>
                            <x-sk.button :href="route('login')">Sign In</x-sk.button>
                        </div>
                    </div>
                @else
                    <h2 id="request-heading" class="font-display text-xl font-bold text-ink">Requests are unavailable</h2>
                    <p class="mt-2 flex items-start gap-2 text-[15px] leading-relaxed text-ink-2">
                        @if ($offering->status === \App\Enums\OfferingStatus::Paused)
                            <x-lucide-hourglass class="mt-1 size-4 shrink-0 text-warning-ink" aria-hidden="true" />
                            <span>{{ $artist->name }} has paused this offering. It stays visible, but new requests aren't being accepted right now — check back later or send them a message.</span>
                        @elseif (! $user->hasVerifiedEmail())
                            <x-lucide-mail class="mt-1 size-4 shrink-0" aria-hidden="true" />
                            <span>Verify your email address to send commission requests.</span>
                        @else
                            <x-lucide-lock class="mt-1 size-4 shrink-0" aria-hidden="true" />
                            <span>This offering isn't accepting requests right now.</span>
                        @endif
                    </p>
                @endif
            </section>

            @if ($moreFromArtist->isNotEmpty())
                <section aria-labelledby="more-heading">
                    <x-ui.section-heading :title="'More from '.$artist->name" id="more-heading" :href="$artist->profileUrl()" link-label="View profile" />
                    <ul class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($moreFromArtist as $other)
                            <li><x-cards.commission :offering="$other" class="h-full" /></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start" aria-label="Offering summary">
            <div class="card p-6">
                <p class="text-sm font-medium text-ink-2">Indicative price</p>
                <p class="mt-1 font-display text-3xl font-extrabold tracking-tight text-ink">{{ $offering->priceLabel() }}</p>
                <dl class="mt-5 space-y-3 border-t border-line pt-5 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="flex items-center gap-2 text-ink-2"><x-lucide-clock class="size-4 text-ink-3" aria-hidden="true" /> Delivery estimate</dt>
                        <dd class="font-semibold text-ink">~{{ $offering->delivery_days }} {{ \Illuminate\Support\Str::plural('day', $offering->delivery_days) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="flex items-center gap-2 text-ink-2"><x-lucide-circle-dot class="size-4 text-ink-3" aria-hidden="true" /> Status</dt>
                        <dd><x-commissions.status-badge :status="$offering->status" /></dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="flex items-center gap-2 text-ink-2"><x-lucide-wallet class="size-4 text-ink-3" aria-hidden="true" /> Currency</dt>
                        <dd class="font-semibold text-ink">{{ $offering->currency }}</dd>
                    </div>
                </dl>

                <div class="mt-6 space-y-3">
                    @if ($isOwner)
                        <x-sk.button :href="route('commissions.edit', $offering)" block>Edit Offering</x-sk.button>
                        <form method="POST" action="{{ route('commissions.destroy', $offering) }}" data-dv-ajax
                            data-dv-confirm="Delete this offering?"
                            data-dv-confirm-body="Finished requests for it will be removed too. To keep them, set the offering to Closed instead.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-ghost w-full justify-center"><x-lucide-trash-2 class="size-4" aria-hidden="true" /> Delete offering</button>
                        </form>
                        @if ($requestCounts['active'] > 0)
                            <p class="text-center text-[13px] text-ink-2">Offerings with active requests can't be deleted.</p>
                        @endif
                    @elseif ($activeRequest)
                        <x-sk.button :href="route('commission-requests.show', $activeRequest)" block>View Your Request</x-sk.button>
                    @elseif ($canRequest)
                        <x-sk.button href="#request" block>Request Commission</x-sk.button>
                    @elseif (! $user)
                        <x-sk.button :href="route('login')" block>Sign In to Request</x-sk.button>
                    @endif
                </div>
            </div>

            {{-- Artist --}}
            <div class="card p-6">
                <p class="text-sm font-medium text-ink-2">Offered by</p>
                <div class="mt-3 flex items-center gap-3">
                    <x-ui.avatar :user="$artist" size="lg" />
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-1.5 font-display text-lg font-bold text-ink">
                            <a href="{{ $artist->profileUrl() }}" class="hover:text-brand-700">{{ $artist->name }}</a>
                            <x-ui.verified-badge :user="$artist" />
                            <x-ui.premium-badge :user="$artist" />
                            <x-ui.demo-badge :user="$artist" />
                        </p>
                        <p class="truncate text-sm text-ink-2">{{ '@'.$artist->username }}</p>
                    </div>
                </div>
                @if ($artist->profile->headline)
                    <p class="mt-4 text-sm leading-relaxed text-ink">{{ $artist->profile->headline }}</p>
                @endif
                <p class="mt-4 flex items-center gap-2 text-sm text-ink-2">
                    <x-lucide-briefcase class="size-4 text-ink-3" aria-hidden="true" />
                    {{ $artist->profile->commission_status->label() }}
                </p>

                <div class="mt-5 grid gap-2.5">
                    <a href="{{ $artist->profileUrl() }}" class="btn btn-outline justify-center"><x-lucide-user-round class="size-4" aria-hidden="true" /> View profile &amp; follow</a>
                    @auth
                        @can('message', $artist)
                            <form method="POST" action="{{ route('messages.start', $artist) }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost w-full justify-center"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Message artist</button>
                            </form>
                        @elseif (! $isOwner && $user->hasVerifiedEmail())
                            <p class="text-center text-[13px] text-ink-2">{{ $artist->name }} only accepts messages from people they follow.</p>
                        @endcan
                    @else
                        <a href="{{ route('login') }}" class="btn btn-ghost justify-center"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Sign in to message</a>
                    @endauth
                </div>
            </div>

            <x-commissions.payment-notice compact />
        </aside>
    </div>
</x-layouts.app>
