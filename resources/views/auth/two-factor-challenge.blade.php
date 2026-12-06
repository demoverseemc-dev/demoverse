<x-layouts.auth title="Two-factor authentication" heading="Two-factor check" subheading="Your account is protected with two-factor authentication.">
    <form method="POST" action="{{ route('two-factor.login.store') }}" class="space-y-5" novalidate
        x-data="{ recovery: @js($errors->has('recovery_code')) }"
        x-init="$watch('recovery', () => {
            const unused = (recovery ? $refs.code : $refs.recovery).querySelector('sakuga-input');
            if (unused) unused.value = '';
            $nextTick(() => (recovery ? $refs.recovery : $refs.code).querySelector('sakuga-input')?.focus());
        })">
        @csrf

        <div class="flex items-start gap-3 rounded-2xl border border-line bg-lavender/70 px-4 py-3.5">
            <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-white text-brand-600 ring-1 ring-line">
                <x-lucide-smartphone class="size-[18px]" aria-hidden="true" x-show="! recovery" />
                <x-lucide-key-round class="size-[18px]" aria-hidden="true" x-show="recovery" x-cloak />
            </span>
            <p class="text-[14.5px] leading-relaxed text-ink-2" aria-live="polite">
                <span x-show="! recovery">Open your authenticator app and enter the 6-digit code it shows for your account.</span>
                <span x-show="recovery" x-cloak>Lost your device? Enter one of the emergency recovery codes you saved when you turned on two-factor authentication.</span>
            </p>
        </div>

        <div x-ref="code" x-show="! recovery" @if ($errors->has('recovery_code')) style="display: none" @endif>
            <x-sk.input name="code" label="Authentication code" autocomplete="one-time-code" placeholder="123 456" />
        </div>

        <div x-ref="recovery" x-show="recovery" @unless ($errors->has('recovery_code')) style="display: none" @endunless>
            <x-sk.input name="recovery_code" label="Recovery code" autocomplete="one-time-code" placeholder="abcde12345-fghij67890" />
        </div>

        <div class="pt-2">
            <x-sk.button type="submit" size="lg" block>Verify &amp; Sign In</x-sk.button>
        </div>

        <p class="text-center text-[15px] text-ink-2">
            <button type="button" class="rounded font-semibold text-brand-700 hover:text-brand-800 hover:underline" x-on:click="recovery = ! recovery">
                <span x-show="! recovery">Use a recovery code instead</span>
                <span x-show="recovery" x-cloak>Use an authentication code instead</span>
            </button>
        </p>
    </form>

    <p class="mt-8 text-center text-[14px] text-ink-2">
        Not you?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline">Sign in with a different account</a>
    </p>
</x-layouts.auth>
