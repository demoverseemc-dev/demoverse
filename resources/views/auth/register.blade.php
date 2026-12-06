<x-layouts.auth title="Create your account" heading="Join the community" subheading="Create your free account to share your work, find teammates and open commissions.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5" novalidate
        x-data="{ handle: @js(Str::lower((string) old('username', ''))) }">
        @csrf

        <div class="grid gap-5 sm:grid-cols-2">
            <x-sk.input name="name" label="Display name" autocomplete="name" placeholder="Mika Tanaka" required />
            <x-sk.input name="username" label="Username" autocomplete="username" placeholder="mika_draws" required
                tooltip="Your public handle and profile address. Lowercase letters, numbers and underscores only."
                x-on:input="handle = $event.target.value.trim().toLowerCase()" />
        </div>
        <p class="-mt-3 break-all text-[13px] text-ink-2">
            Your profile:
            <span class="font-medium text-ink">{{ Str::after(route('artists.index'), '://') }}/<span class="text-brand-700" x-text="handle || 'username'">{{ old('username') ? Str::lower(old('username')) : 'username' }}</span></span>
        </p>

        <x-sk.input name="email" label="Email" type="email" autocomplete="email" placeholder="you@studio.com" required
            hint="We'll send a link to verify it. It's never shown on your profile." />

        <div class="grid gap-5 sm:grid-cols-2">
            <x-sk.input name="password" label="Password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required />
            <x-sk.input name="password_confirmation" label="Confirm password" type="password" autocomplete="new-password" placeholder="Repeat password" required />
        </div>
        <p class="-mt-3 text-[13px] text-ink-2">Use 8+ characters with a mix of letters and numbers.</p>

        <div class="rounded-2xl border border-line bg-lavender/60 p-4 sm:p-5">
            <x-form.role-picker
                label="What do you create?"
                hint="Choose every role that fits — shown on your profile and used to help collaborators find you. You can change them later."
            />
        </div>

        <div>
            <x-sk.checkbox name="terms" value="1">
                <span>
                    I agree to the
                    <a href="{{ route('terms') }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 underline-offset-2 hover:underline">Terms of Service</a>
                    and
                    <a href="{{ route('privacy') }}" target="_blank" rel="noopener" class="font-semibold text-brand-700 underline-offset-2 hover:underline">Privacy Policy</a>
                </span>
            </x-sk.checkbox>
            <p class="field-error" data-error-for="terms" role="alert">{{ $errors->first('terms') }}</p>
        </div>

        <div class="pt-2">
            <x-sk.button type="submit" size="lg" block>Sign Up</x-sk.button>
        </div>
    </form>

    <p class="mt-8 text-center text-[15px] text-ink-2">
        Already have an account?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline">Sign in</a>
    </p>
</x-layouts.auth>
