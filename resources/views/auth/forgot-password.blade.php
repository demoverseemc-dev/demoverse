<x-layouts.auth title="Reset your password" heading="Forgot your password?" subheading="No problem. Enter the email you signed up with and we'll send you a link to choose a new one.">
    @if (session('status'))
        <x-auth.status>{{ session('status') }}</x-auth.status>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5" novalidate>
        @csrf

        <x-sk.input name="email" label="Email" type="email" autocomplete="email" placeholder="you@studio.com" required />

        <div class="pt-2">
            <x-sk.button type="submit" size="lg" block>Email Reset Link</x-sk.button>
        </div>
    </form>

    <p class="mt-8 text-center text-[15px] text-ink-2">
        Remembered it?
        <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline">Back to sign in</a>
    </p>
</x-layouts.auth>
