@props(['entitlements'])

{{--
    Opens when a plan limit stops an action: the server's 422 "plan_limit" response (uploads, pins) or a
    client-side pre-check (window event "dv-plan-limit" with {key, message}). Free members are offered
    Premium; Premium members just see the limit (nothing to sell them).
--}}
@php
    $premiumPlan = config('premium.plans.premium');
@endphp
<div
    x-data="{
        open: false,
        message: '',
        premium: @js($entitlements->isPremium()),
        show(detail) {
            if (! detail) return;
            this.message = detail.message || 'You have reached a limit of your plan.';
            if (typeof detail.premium === 'boolean') this.premium = detail.premium;
            this.open = true;
            this.$nextTick(() => this.$refs.primary?.focus());
        },
        fromError(error) {
            const limit = error?.data?.plan_limit;
            if (limit) this.show({ ...limit, message: error.data.message });
        },
    }"
    x-on:dv-plan-limit.window="show($event.detail)"
    x-on:dv:action-error.window="fromError($event.detail)"
    x-on:dv:error.window="fromError($event.detail)"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[56] flex items-end justify-center p-0 sm:items-center sm:p-6"
    role="dialog" aria-modal="true" aria-labelledby="dv-upgrade-title" aria-describedby="dv-upgrade-message"
>
    <div class="absolute inset-0 bg-ink/40 backdrop-blur-[2px]" x-show="open" x-transition.opacity x-on:click="open = false"></div>
    <div
        x-show="open"
        x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-trap.inert.noscroll="open"
        class="relative w-full max-w-md overflow-hidden rounded-t-[var(--radius-modal)] border border-line bg-white shadow-lift sm:rounded-[var(--radius-modal)]"
    >
        <div class="dv-premium-gradient relative px-6 pb-6 pt-7 text-white">
            <button type="button" class="absolute right-3 top-3 grid size-9 place-items-center rounded-full text-white/85 hover:bg-white/15 hover:text-white" x-on:click="open = false" aria-label="Close">
                <x-lucide-x class="size-5" aria-hidden="true" />
            </button>
            <span class="grid size-12 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/25">
                <x-ui.premium-badge force :interactive="false" class="!size-7" />
            </span>
            <h2 id="dv-upgrade-title" class="mt-4 font-display text-xl font-extrabold" x-text="premium ? 'You’ve reached your limit' : 'Unlock more with Premium'">Unlock more with Premium</h2>
            <p id="dv-upgrade-message" class="mt-1.5 text-[15px] leading-relaxed text-white/90" x-text="message"></p>
        </div>

        <div class="px-6 py-5">
            <template x-if="! premium">
                <div>
                    <ul class="space-y-2.5 text-[15px] text-ink">
                        <li class="flex items-center gap-2.5"><x-lucide-hard-drive class="size-4 shrink-0 text-brand-600" aria-hidden="true" /> {{ \App\Support\Entitlements::premiumStorageLabel() }} of storage</li>
                        <li class="flex items-center gap-2.5"><x-lucide-pin class="size-4 shrink-0 text-brand-600" aria-hidden="true" /> Pin up to {{ $premiumPlan['pinned_projects'] }} projects</li>
                        <li class="flex items-center gap-2.5"><x-lucide-chart-line class="size-4 shrink-0 text-brand-600" aria-hidden="true" /> Advanced project analytics</li>
                        <li class="flex items-center gap-2.5"><x-lucide-gem class="size-4 shrink-0 text-brand-600" aria-hidden="true" /> The Premium diamond badge</li>
                    </ul>
                    <p class="mt-4 text-sm text-ink-2">From {{ \App\Support\PremiumPricing::format(\App\Enums\BillingInterval::Monthly->amount()) }}/month. Your files are never deleted if you stop.</p>
                    <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                        <button type="button" class="btn btn-outline" x-on:click="open = false">Not now</button>
                        <a x-ref="primary" href="{{ route('premium.show') }}" class="btn btn-primary"><x-lucide-gem class="size-4" aria-hidden="true" /> See Premium</a>
                    </div>
                </div>
            </template>
            <template x-if="premium">
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <a href="{{ route('settings.edit') }}#premium" class="btn btn-outline">View storage</a>
                    <button x-ref="primary" type="button" class="btn btn-primary" x-on:click="open = false">OK</button>
                </div>
            </template>
        </div>
    </div>
</div>
