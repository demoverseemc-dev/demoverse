<x-layouts.auth title="Choose a new password" heading="Choose a new password" subheading="Pick something strong that you don't use anywhere else.">
    <form method="POST" action="{{ route('password.update') }}" class="space-y-5" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-sk.input name="email" label="Email" type="email" autocomplete="email" :value="$request->input('email')" required />
        @error('token')
            <p class="field-error -mt-3" role="alert">{{ $message }}</p>
        @enderror

        <x-sk.input name="password" label="New password" type="password" autocomplete="new-password" placeholder="At least 8 characters" required
            hint="Use 8+ characters with a mix of letters and numbers." />

        <x-sk.input name="password_confirmation" label="Confirm new password" type="password" autocomplete="new-password" placeholder="Repeat password" required />

        <div class="pt-2">
            <x-sk.button type="submit" size="lg" block>Reset Password</x-sk.button>
        </div>
    </form>

    <p class="mt-8 text-center text-[15px] text-ink-2">
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline">Back to sign in</a>
    </p>
</x-layouts.auth>
