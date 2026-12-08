@php
    /**
     * Verification: a staff-reviewed badge (blue for creators, gold for organizations). Premium never grants it.
     *
     * @var \App\Models\VerificationRequest|null $verificationRequest  the member's latest request
     */
    $badge = $user->verificationBadge();
    $isPending = $verificationRequest?->isPending() ?? false;
    $wasRejected = $verificationRequest?->status === \App\Enums\VerificationStatus::Rejected;
@endphp

<x-dashboard.settings-section anchor="verification" icon="badge-check" title="Verification"
    description="A verified badge tells people your account really belongs to you or your organization.">
    @if ($badge)
        <div class="flex items-start gap-4 rounded-2xl border border-line bg-surface-2/60 p-5">
            <span class="text-3xl leading-none"><x-ui.verified-badge :user="$user" /></span>
            <div class="min-w-0">
                <p class="font-display text-[17px] font-bold text-ink">{{ $badge->badgeLabel() }}</p>
                <p class="mt-1 text-sm leading-relaxed text-ink-2">
                    Your account was verified{{ $user->verified_at ? ' on '.$user->verified_at->format('M j, Y') : '' }}.
                    The badge appears next to your name across {{ config('demoverse.brand') }}. If your details change, contact the {{ config('demoverse.brand') }} team.
                </p>
            </div>
        </div>
    @elseif ($isPending)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5" data-verification-status="pending">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p class="flex items-center gap-2 font-display text-[17px] font-bold text-ink">
                        <x-lucide-clock class="size-4 text-warning-ink" aria-hidden="true" /> Request in review
                    </p>
                    <p class="mt-1 text-sm leading-relaxed text-ink-2">
                        You applied as a <strong class="font-semibold text-ink">{{ \Illuminate\Support\Str::lower($verificationRequest->type->label()) }}</strong>
                        ({{ $verificationRequest->display_name }}) on {{ $verificationRequest->created_at->format('M j, Y') }}.
                        An admin will review it and you'll get a notification with the decision.
                    </p>
                </div>
                <form method="POST" action="{{ route('settings.verification.cancel', $verificationRequest) }}" data-dv-ajax class="shrink-0"
                    data-dv-confirm="Withdraw your verification request?" data-dv-confirm-label="Withdraw">
                    @csrf
                    <button type="submit" class="btn btn-outline btn-sm">Withdraw request</button>
                </form>
            </div>
        </div>
    @else
        @if ($wasRejected)
            <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm leading-relaxed text-ink-2" role="note">
                <p class="font-semibold text-ink">Your last request wasn't approved.</p>
                @if ($verificationRequest->decision_note)
                    <p class="mt-1">Reviewer's note: {{ $verificationRequest->decision_note }}</p>
                @endif
                <p class="mt-1">You're welcome to apply again with more detail or links.</p>
            </div>
        @endif

        <ul class="mb-6 grid gap-3 text-sm text-ink-2 sm:grid-cols-2">
            <li class="flex gap-3 rounded-2xl border border-line p-4">
                <span class="text-xl leading-none text-[#1877f2]" aria-hidden="true"><x-lucide-badge-check class="size-6" /></span>
                <span><strong class="block font-semibold text-ink">Blue badge: creators</strong> Artists, animators and developers with a public body of work.</span>
            </li>
            <li class="flex gap-3 rounded-2xl border border-line p-4">
                <span class="text-xl leading-none text-[#b7791f]" aria-hidden="true"><x-lucide-badge-check class="size-6" /></span>
                <span><strong class="block font-semibold text-ink">Gold badge: organizations</strong> Studios, schools, companies and official groups.</span>
            </li>
        </ul>
        <p class="mb-5 text-sm text-ink-2">Verification is reviewed by the {{ config('demoverse.brand') }} team. It isn't included with Premium and can't be bought.</p>

        <form method="POST" action="{{ route('settings.verification.store') }}" data-dv-ajax class="space-y-5">
            @csrf

            <fieldset>
                <legend class="field-label">I'm applying as <span class="text-brand-600" aria-hidden="true">*</span></legend>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    @foreach (\App\Enums\VerificationType::cases() as $type)
                        <label class="flex cursor-pointer items-center gap-3 rounded-2xl border-2 border-line bg-white p-3.5 transition hover:border-brand-300 has-[:checked]:border-brand-500 has-[:focus-visible]:ring-4 has-[:focus-visible]:ring-brand-200">
                            <input type="radio" name="type" value="{{ $type->value }}" class="size-4 accent-brand-600" @checked(old('type', 'creator') === $type->value)>
                            <x-dynamic-component :component="$type === \App\Enums\VerificationType::Organization ? 'lucide-building-2' : 'lucide-user-round-check'" class="size-5 text-ink-2" aria-hidden="true" />
                            <span class="text-[15px] font-semibold text-ink">{{ $type->label() }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="field-error" data-error-for="type"></p>
            </fieldset>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-sk.input name="display_name" label="Name to verify" :value="old('display_name', $user->name)" required maxlength="120"
                    hint="Your public name, or your organization's official name." />
                <x-sk.input name="category" label="Field or category" :value="old('category')" required maxlength="80"
                    placeholder="e.g. 2D animation, indie game studio" />
            </div>

            <x-form.textarea name="reason" label="Why should this account be verified?" rows="5" maxlength="2000" required
                placeholder="Tell us about your work, audience or organization, and anything that shows this account is really you." />

            <div x-data="{ links: @js(array_values(array_filter((array) old('links', [$profile->website_url ?? ''])) ?: [''])) }">
                <p class="field-label">Links that prove it's you <span class="text-brand-600" aria-hidden="true">*</span></p>
                <p class="mt-0.5 text-xs text-ink-2">Your website, portfolio, store page or official social accounts. Up to 5.</p>
                <div class="mt-2 space-y-2">
                    <template x-for="(link, index) in links" :key="index">
                        <div class="flex items-center gap-2">
                            <input type="url" name="links[]" x-model="links[index]" class="control" placeholder="https://" maxlength="255"
                                :aria-label="'Link ' + (index + 1)">
                            <button type="button" class="icon-btn shrink-0" x-show="links.length > 1" x-on:click="links.splice(index, 1)" :aria-label="'Remove link ' + (index + 1)">
                                <x-lucide-x class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                    </template>
                </div>
                <button type="button" class="btn btn-ghost btn-sm mt-2" x-show="links.length < 5" x-on:click="links.push('')">
                    <x-lucide-plus class="size-4" aria-hidden="true" /> Add another link
                </button>
                <p class="field-error" data-error-for="links"></p>
            </div>

            <x-sk.input name="contact_email" type="email" label="Contact email (optional)" :value="old('contact_email')"
                hint="Only if the team should reach you somewhere other than your account email." />

            <div>
                <x-sk.checkbox name="confirm">The information above is accurate, and I'm authorized to represent this person or organization.</x-sk.checkbox>
                <p class="field-error" data-error-for="confirm"></p>
            </div>

            <div class="flex justify-end border-t border-line pt-6">
                <x-sk.button type="submit">Send Request</x-sk.button>
            </div>
        </form>
    @endif
</x-dashboard.settings-section>
