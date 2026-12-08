@use('App\Enums\CommissionRequestStatus', 'Status')
@php
    $r = $commissionRequest;
    $currency = $offering->currency;
    $client = $r->client;
    $artist = $r->artist;

    $actions = [
        'accepted' => ['label' => 'Accept Request', 'variant' => 'primary', 'confirm' => null, 'body' => null, 'danger' => false],
        'rejected' => ['label' => 'Decline', 'variant' => 'secondary', 'confirm' => 'Decline this request?', 'body' => $client->name.' will be notified. This can\'t be undone.', 'danger' => true],
        'in_progress' => ['label' => 'Start Work', 'variant' => 'primary', 'confirm' => null, 'body' => null, 'danger' => false],
        'completed' => ['label' => 'Mark Completed', 'variant' => 'primary', 'confirm' => 'Mark this commission as completed?', 'body' => $client->name.' will be asked to leave private feedback.', 'danger' => false],
        'cancelled' => [
            'label' => $isArtist ? 'Cancel Commission' : 'Cancel Request',
            'variant' => 'secondary',
            'confirm' => $isArtist ? 'Cancel this commission?' : 'Cancel your request?',
            'body' => ($isArtist ? $client->name : $artist->name).' will be notified. This can\'t be undone.',
            'danger' => true,
        ],
    ];

    $steps = [Status::Pending, Status::Accepted, Status::InProgress, Status::Completed];
    $currentIndex = array_search($r->status, $steps, true);
    $terminated = in_array($r->status, [Status::Cancelled, Status::Rejected], true);

    $nextStep = match (true) {
        $r->status === Status::Pending && $isArtist => 'Review the brief, then accept or decline it.',
        $r->status === Status::Pending => 'Waiting for '.$artist->name.' to review your brief.',
        $r->status === Status::Accepted && $isArtist => 'Agree on details and payment with '.$client->name.', then start work.',
        $r->status === Status::Accepted => $artist->name.' accepted. Agree on details and payment directly with them.',
        $r->status === Status::InProgress && $isArtist => 'Mark the commission completed once you\'ve delivered the work.',
        $r->status === Status::InProgress => $artist->name.' is working on your commission.',
        $r->status === Status::Completed => 'This commission is complete.',
        $r->status === Status::Rejected => 'This request was declined.',
        default => 'This request was cancelled.',
    };
@endphp

<x-layouts.app :title="'Request · '.$offering->title">
    <nav aria-label="Breadcrumb" class="mb-6">
        <ol class="flex flex-wrap items-center gap-1.5 text-sm text-ink-2">
            <li><a href="{{ route('commissions.manage', ['tab' => $isArtist ? 'incoming' : 'mine']) }}" class="font-medium hover:text-brand-700">My Commissions</a></li>
            <li aria-hidden="true"><x-lucide-chevron-right class="size-4 text-ink-3" /></li>
            <li aria-current="page" class="text-ink">Request #{{ $r->id }}</li>
        </ol>
    </nav>

    <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div class="min-w-0">
            <p class="eyebrow">{{ $isArtist ? 'Incoming commission request' : 'Your commission request' }}</p>
            <h1 class="mt-2 font-display text-3xl font-extrabold leading-tight tracking-tight text-ink sm:text-4xl">
                <a href="{{ route('commissions.show', $offering) }}" class="hover:text-brand-700">{{ $offering->title }}</a>
            </h1>
            <p class="mt-2 text-[15px] text-ink-2">
                Requested by <span class="font-semibold text-ink">{{ $client->name }}</span>
                on <time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->format('M j, Y') }}</time>
            </p>
        </div>
        <x-commissions.status-badge :status="$r->status" class="shrink-0 !px-3 !py-1.5 !text-sm" />
    </header>

    <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_360px]">
        <div class="min-w-0 space-y-6">
            {{-- Brief --}}
            <section class="card p-6 sm:p-8" aria-labelledby="brief-heading">
                <h2 id="brief-heading" class="font-display text-lg font-bold text-ink">Brief</h2>
                <div class="prose-dv mt-3 text-[15px] leading-relaxed text-ink">{!! nl2br(e($r->brief)) !!}</div>

                <dl class="mt-6 grid gap-4 border-t border-line pt-6 sm:grid-cols-2">
                    <div class="rounded-2xl bg-surface-2 p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-2"><x-lucide-wallet class="size-4 text-ink-3" aria-hidden="true" /> Client budget</dt>
                        <dd class="mt-1 font-display text-lg font-bold text-ink">{{ $r->budget_cents ? \App\Models\CommissionOffering::formatMoney($r->budget_cents, $currency) : 'Not specified' }}</dd>
                    </div>
                    <div class="rounded-2xl bg-surface-2 p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-2"><x-lucide-calendar-clock class="size-4 text-ink-3" aria-hidden="true" /> Deadline</dt>
                        <dd class="mt-1 font-display text-lg font-bold text-ink">{{ $r->deadline ? $r->deadline->format('M j, Y') : 'Flexible' }}</dd>
                    </div>
                    <div class="rounded-2xl bg-surface-2 p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-2"><x-lucide-receipt class="size-4 text-ink-3" aria-hidden="true" /> Indicative price</dt>
                        <dd class="mt-1 font-display text-lg font-bold text-ink">{{ $offering->priceLabel() }}</dd>
                    </div>
                    <div class="rounded-2xl bg-surface-2 p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-2"><x-lucide-clock class="size-4 text-ink-3" aria-hidden="true" /> Delivery estimate</dt>
                        <dd class="mt-1 font-display text-lg font-bold text-ink">~{{ $offering->delivery_days }} days</dd>
                    </div>
                </dl>

                <h3 class="mt-6 text-sm font-semibold text-ink">Options</h3>
                @if (! empty($r->options))
                    <ul class="mt-2 flex flex-wrap gap-2">
                        @foreach ($r->options as $option)
                            @if (isset(\App\Models\CommissionRequest::OPTIONS[$option]))
                                <li class="chip gap-1.5"><x-lucide-check class="size-3.5 text-brand-600" aria-hidden="true" /> {{ \App\Models\CommissionRequest::OPTIONS[$option] }}</li>
                            @endif
                        @endforeach
                    </ul>
                @else
                    <p class="mt-1 text-sm text-ink-2">No add-ons selected.</p>
                @endif
            </section>

            @if ($r->artist_note)
                <section class="card border-l-4 border-l-brand-500 p-6" aria-labelledby="note-heading">
                    <h2 id="note-heading" class="flex items-center gap-2 font-display text-base font-bold text-ink">
                        <x-ui.avatar :user="$artist" size="xs" /> Note from {{ $artist->name }}
                    </h2>
                    <p class="mt-3 text-[15px] leading-relaxed text-ink">{!! nl2br(e($r->artist_note)) !!}</p>
                </section>
            @endif

            {{-- Private feedback --}}
            @if ($r->status === Status::Completed)
                <section class="card p-6 sm:p-8" aria-labelledby="feedback-heading">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="feedback-heading" class="font-display text-lg font-bold text-ink">Private feedback</h2>
                        <span class="badge badge-neutral"><x-lucide-lock class="size-3.5" aria-hidden="true" /> Only you two can see this</span>
                    </div>

                    @if ($r->client_rating)
                        <div class="mt-4 flex items-center gap-1" role="img" aria-label="Rated {{ $r->client_rating }} out of 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <x-lucide-star @class(['size-6', 'fill-brand-500 text-brand-500' => $i <= $r->client_rating, 'text-line-strong' => $i > $r->client_rating]) aria-hidden="true" />
                            @endfor
                            <span class="ml-2 text-sm font-semibold text-ink">{{ $r->client_rating }}/5</span>
                        </div>
                        @if ($r->client_feedback)
                            <blockquote class="mt-4 rounded-2xl bg-surface-2 p-4 text-[15px] leading-relaxed text-ink">{!! nl2br(e($r->client_feedback)) !!}</blockquote>
                        @endif
                        <p class="mt-3 text-[13px] text-ink-2">Shared by {{ $client->name }}. Ratings are never published or added to any public score.</p>
                    @elseif (! $isArtist)
                        @can('leaveFeedback', $r)
                            <p class="mt-2 text-[15px] text-ink-2">How was working with {{ $artist->name }}? Your rating is shared only with them — it's never public or aggregated.</p>
                            <form method="POST" action="{{ route('commission-requests.feedback', $r) }}" data-dv-ajax class="mt-5 space-y-5" novalidate>
                                @csrf
                                <x-sk.rating name="client_rating" label="Rate your experience" />
                                <x-form.textarea name="client_feedback" label="Feedback (optional)" rows="4" maxlength="2000" placeholder="What went well? What could be better?" />
                                <div class="flex justify-end">
                                    <x-sk.button type="submit">Send Feedback</x-sk.button>
                                </div>
                            </form>
                        @endcan
                    @else
                        <p class="mt-2 text-[15px] text-ink-2">{{ $client->name }} hasn't left feedback yet. If they do, only you two will see it.</p>
                    @endif
                </section>
            @endif
        </div>

        {{-- Sidebar --}}
        <aside class="space-y-6 lg:sticky lg:top-24 lg:self-start" aria-label="Request status">
            <section class="card p-6" aria-labelledby="status-heading">
                <h2 id="status-heading" class="font-display text-base font-bold text-ink">Status</h2>

                @if ($terminated)
                    <p class="mt-3 flex items-center gap-2"><x-commissions.status-badge :status="$r->status" /></p>
                @else
                    <ol class="mt-4 space-y-3" aria-label="Progress">
                        @foreach ($steps as $index => $step)
                            @php($state = $index < $currentIndex ? 'done' : ($index === $currentIndex ? 'current' : 'todo'))
                            <li class="flex items-center gap-3" @if ($state === 'current') aria-current="step" @endif>
                                <span @class([
                                    'grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold',
                                    'bg-brand-600 text-white' => $state === 'done',
                                    'bg-brand-100 text-brand-800 ring-2 ring-brand-500' => $state === 'current',
                                    'bg-surface-2 text-ink-2 ring-1 ring-line' => $state === 'todo',
                                ])>
                                    @if ($state === 'done')
                                        <x-lucide-check class="size-4" aria-hidden="true" />
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </span>
                                <span @class(['text-sm', 'font-semibold text-ink' => $state !== 'todo', 'text-ink-2' => $state === 'todo'])>{{ $step->label() }}</span>
                                <span class="sr-only">({{ $state === 'done' ? 'done' : ($state === 'current' ? 'current step' : 'upcoming') }})</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                <p class="mt-5 rounded-xl bg-lavender p-3 text-sm leading-relaxed text-brand-900">{{ $nextStep }}</p>

                @if ($transitions !== [])
                    <div class="mt-5 border-t border-line pt-5" @if ($isArtist) x-data="{ note: '' }" @endif>
                        @if ($isArtist)
                            <label for="artist-note" class="field-label">Note to {{ $client->name }} <span class="font-normal text-ink-2">(optional)</span></label>
                            <textarea id="artist-note" x-model="note" rows="3" maxlength="1000" class="control resize-y" placeholder="Sent along with your next status update."></textarea>
                            <p class="field-hint">Saved with the status change you choose below.</p>
                        @endif
                        <div class="mt-4 flex flex-wrap gap-3">
                            @foreach ($transitions as $transition)
                                @php($action = $actions[$transition->value])
                                @if ($isArtist)
                                    <x-sk.button size="sm" :variant="$action['variant']" :action="route('commission-requests.update', $r)" method="PATCH"
                                        :confirm="$action['confirm']" :data-confirm-body="$action['body']" :data-confirm-danger="$action['danger'] ? 'true' : 'false'"
                                        x-bind:data-payload="JSON.stringify({ status: '{{ $transition->value }}', artist_note: note })" data-reload>{{ $action['label'] }}</x-sk.button>
                                @else
                                    <x-sk.button size="sm" :variant="$action['variant']" :action="route('commission-requests.update', $r)" method="PATCH"
                                        :confirm="$action['confirm']" :data-confirm-body="$action['body']" :data-confirm-danger="$action['danger'] ? 'true' : 'false'"
                                        :data-payload="json_encode(['status' => $transition->value])" data-reload>{{ $action['label'] }}</x-sk.button>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif

                <h3 class="mt-6 text-sm font-semibold text-ink">Timeline</h3>
                <ol class="mt-3 space-y-3 border-l-2 border-brand-100 pl-4 text-sm">
                    <li class="relative">
                        <span class="absolute -left-[23px] top-1 size-3 rounded-full bg-brand-300 ring-4 ring-white" aria-hidden="true"></span>
                        <p class="font-medium text-ink">Request sent</p>
                        <p class="text-ink-2"><time datetime="{{ $r->created_at->toIso8601String() }}">{{ $r->created_at->format('M j, Y · g:i A') }}</time></p>
                    </li>
                    @if ($r->status_changed_at)
                        <li class="relative">
                            <span class="absolute -left-[23px] top-1 size-3 rounded-full bg-brand-600 ring-4 ring-white" aria-hidden="true"></span>
                            <p class="font-medium text-ink">Marked {{ strtolower($r->status->label()) }}</p>
                            <p class="text-ink-2"><time datetime="{{ $r->status_changed_at->toIso8601String() }}">{{ $r->status_changed_at->format('M j, Y · g:i A') }}</time></p>
                        </li>
                    @endif
                </ol>
            </section>

            {{-- Other party --}}
            <section class="card p-6" aria-labelledby="party-heading">
                <h2 id="party-heading" class="text-sm font-medium text-ink-2">{{ $isArtist ? 'Client' : 'Artist' }}</h2>
                <div class="mt-3 flex items-center gap-3">
                    <x-ui.avatar :user="$otherParty" size="md" />
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-1.5 font-display font-bold text-ink">
                            <a href="{{ $otherParty->profileUrl() }}" class="hover:text-brand-700">{{ $otherParty->name }}</a>
                            <x-ui.verified-badge :user="$otherParty" />
                            <x-ui.premium-badge :user="$otherParty" />
                            <x-ui.demo-badge :user="$otherParty" />
                        </p>
                        <p class="truncate text-sm text-ink-2">{{ '@'.$otherParty->username }}</p>
                    </div>
                </div>
                @can('message', $otherParty)
                    <form method="POST" action="{{ route('messages.start', $otherParty) }}" class="mt-5">
                        @csrf
                        <button type="submit" class="btn btn-outline w-full justify-center"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Message {{ $otherParty->name }}</button>
                    </form>
                @else
                    <p class="mt-4 text-[13px] text-ink-2">{{ $otherParty->name }} only accepts messages from people they follow.</p>
                @endcan
            </section>

            <x-commissions.payment-notice compact />
        </aside>
    </div>
</x-layouts.app>
