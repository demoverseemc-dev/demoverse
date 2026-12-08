{{-- One account in the admin verification list: grant / change the badge type, or remove verification. --}}
@php($badge = $member->verificationBadge())
<li x-data="{ open: false }" class="p-4 sm:px-6" data-verification-account="{{ $member->id }}">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex min-w-0 flex-1 items-center gap-3">
            <x-ui.avatar :user="$member" size="sm" />
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 truncate font-semibold text-ink">
                    <a href="{{ $member->profileUrl() }}" class="truncate hover:text-brand-700">{{ $member->name }}</a>
                    <x-ui.verified-badge :user="$member" />
                    <x-ui.premium-badge :user="$member" />
                </p>
                <p class="truncate text-sm text-ink-2">{{ '@'.$member->username }} · {{ $member->email }}</p>
            </div>
        </div>
        <p class="text-sm font-semibold text-ink sm:w-[260px]">
            @if ($badge)
                {{ $badge->badgeLabel() }}
                <span class="block text-xs font-normal text-ink-2">since {{ $member->verified_at->format('M j, Y') }}</span>
            @else
                Not verified
            @endif
        </p>
        <button type="button" class="btn btn-outline btn-sm shrink-0" x-on:click="open = ! open" :aria-expanded="open ? 'true' : 'false'" aria-controls="verify-{{ $member->id }}">
            <x-lucide-settings class="size-4" aria-hidden="true" /> Manage
        </button>
    </div>

    <div id="verify-{{ $member->id }}" x-show="open" x-cloak class="mt-4 grid gap-4 rounded-2xl border border-line bg-surface-2/50 p-4 md:grid-cols-2">
        @if (auth()->user()->is($member))
            <p class="text-sm text-ink-2 md:col-span-2">Another admin has to change your own verification.</p>
        @else
            <form method="POST" action="{{ route('admin.verification.grant', $member) }}" data-dv-ajax x-on:dv:success="setTimeout(() => window.location.reload(), 900)" class="space-y-3">
                @csrf
                <h3 class="font-semibold text-ink">{{ $badge ? 'Change badge' : 'Verify account' }}</h3>
                <div class="grid grid-cols-[150px_minmax(0,1fr)] gap-3">
                    <div>
                        <label for="verify-type-{{ $member->id }}" class="field-label">Badge</label>
                        <select id="verify-type-{{ $member->id }}" name="type" class="control">
                            @foreach (\App\Enums\VerificationType::cases() as $type)
                                <option value="{{ $type->value }}" @selected($badge === $type)>{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="verify-reason-{{ $member->id }}" class="field-label">Reason</label>
                        <input id="verify-reason-{{ $member->id }}" name="reason" type="text" maxlength="200" class="control" placeholder="e.g. Official studio account" required>
                    </div>
                </div>
                <p class="text-sm text-danger-ink" data-error-for="type"></p>
                <p class="text-sm text-danger-ink" data-error-for="reason"></p>
                <button type="submit" class="btn btn-primary btn-sm"><x-lucide-badge-check class="size-4" aria-hidden="true" /> {{ $badge ? 'Save badge' : 'Verify' }}</button>
            </form>

            @if ($badge)
                <form method="POST" action="{{ route('admin.verification.revoke', $member) }}" data-dv-ajax
                    data-dv-confirm="Remove verification from {{ '@'.$member->username }}?" data-dv-confirm-body="The badge disappears immediately and the member is notified." data-dv-confirm-label="Remove"
                    x-on:dv:success="setTimeout(() => window.location.reload(), 900)" class="space-y-3">
                    @csrf
                    <h3 class="font-semibold text-ink">Remove verification</h3>
                    <div>
                        <label for="unverify-reason-{{ $member->id }}" class="field-label">Reason</label>
                        <input id="unverify-reason-{{ $member->id }}" name="reason" type="text" maxlength="200" class="control" placeholder="Shown to the member" required>
                    </div>
                    <p class="text-sm text-danger-ink" data-error-for="reason"></p>
                    <button type="submit" class="btn btn-danger-ghost btn-sm"><x-lucide-circle-x class="size-4" aria-hidden="true" /> Remove</button>
                </form>
            @endif
        @endif
    </div>
</li>
