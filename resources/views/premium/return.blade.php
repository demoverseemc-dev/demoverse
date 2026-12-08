@php
    /** @var \App\Models\PaymentTransaction $transaction */
    $initial = [
        'status' => $transaction->status->value,
        'premium' => auth()->user()->fresh()->isPremium(),
        'expires_label' => auth()->user()->fresh()->premium_expires_at?->format('F j, Y'),
    ];
@endphp

<x-layouts.app title="Confirming payment">
    <div class="mx-auto max-w-xl py-6 sm:py-12"
        x-data="{
            status: @js($initial['status']),
            premium: @js($initial['premium']),
            expires: @js($initial['expires_label']),
            checks: 0,
            timer: null,
            init() {
                if (this.status === 'pending') this.timer = setInterval(() => this.check(), 3000);
            },
            destroy() { clearInterval(this.timer); },
            async check() {
                this.checks++;
                try {
                    const data = await window.DV.request(@js($statusUrl), { method: 'GET' });
                    this.status = data.status;
                    this.premium = data.premium;
                    this.expires = data.expires_label;
                    if (data.final) {
                        clearInterval(this.timer);
                        if (data.status === 'paid') window.DV.toast('Premium is active');
                    }
                } catch (error) {
                    /* keep waiting; the next check may succeed */
                }
                if (this.checks >= 40) clearInterval(this.timer);
            },
        }">
        <div class="card overflow-hidden text-center">
            <div class="dv-premium-gradient px-6 py-8 text-white">
                <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-white/15 ring-1 ring-white/25">
                    <x-ui.premium-badge force :interactive="false" class="!size-8" />
                </span>
                <h1 class="mt-4 font-display text-2xl font-extrabold" aria-live="polite">
                    <span x-show="status === 'pending'">Confirming your payment…</span>
                    <span x-show="status === 'paid'" x-cloak>You're Premium!</span>
                    <span x-show="['failed', 'expired', 'canceled'].includes(status)" x-cloak>Payment not completed</span>
                    <span x-show="status === 'refunded'" x-cloak>Payment refunded</span>
                </h1>
            </div>

            <div class="space-y-4 px-6 py-7">
                <div x-show="status === 'pending'" class="space-y-3">
                    <span class="mx-auto block size-8 animate-spin rounded-full border-[3px] border-brand-100 border-t-brand-600" aria-hidden="true"></span>
                    <p class="text-[15px] leading-relaxed text-ink-2">
                        We're waiting for PayMongo to confirm your payment. This usually takes a few seconds — you can leave this page; Premium switches on by itself once it's confirmed.
                    </p>
                    <p x-show="checks >= 40" x-cloak class="text-sm text-ink-2">Still waiting. Check <a href="{{ route('settings.edit') }}#premium" class="font-semibold text-brand-700 hover:underline">Settings → Premium</a> in a few minutes.</p>
                </div>

                <div x-show="status === 'paid'" x-cloak class="space-y-4">
                    <p class="text-[15px] leading-relaxed text-ink-2">Thank you! Your payment was confirmed<span x-show="expires"> and Premium is active until <strong class="text-ink" x-text="expires"></strong></span>.</p>
                    <div class="flex flex-col justify-center gap-2 sm:flex-row">
                        <a href="{{ route('profile.show') }}" class="btn btn-primary">See your badge</a>
                        <a href="{{ route('settings.edit') }}#premium" class="btn btn-outline">Manage Premium</a>
                    </div>
                </div>

                <div x-show="['failed', 'expired', 'canceled'].includes(status)" x-cloak class="space-y-4">
                    <p class="text-[15px] leading-relaxed text-ink-2">You were not charged for this checkout. You can try again with GCash, Maya or a card.</p>
                    <a href="{{ route('premium.show') }}#plans" class="btn btn-primary">Try again</a>
                </div>

                <div x-show="status === 'refunded'" x-cloak>
                    <a href="{{ route('settings.edit') }}#premium" class="btn btn-outline">View payment history</a>
                </div>

                <p class="text-xs text-ink-2">Reference <span class="font-mono">{{ $transaction->payment_reference }}</span></p>
            </div>
        </div>
    </div>
</x-layouts.app>
