<x-layouts.auth title="Sign in" heading="Welcome back" :subheading="'Sign in to keep creating with the '.config('demoverse.brand').' community.'">
    @if (session('status'))
        <x-auth.status>{{ session('status') }}</x-auth.status>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5" novalidate>
        @csrf

        <x-sk.input name="email" label="Email" type="email" autocomplete="email" placeholder="you@studio.com" required />

        <div>
            <x-sk.input name="password" label="Password" type="password" autocomplete="current-password" placeholder="Your password" required />
            @if (Route::has('password.request'))
                <div class="mt-2 flex justify-end">
                    <a href="{{ route('password.request') }}" class="rounded text-sm font-semibold text-brand-700 hover:text-brand-800 hover:underline">Forgot password?</a>
                </div>
            @endif
        </div>

        <x-sk.checkbox name="remember">Remember me</x-sk.checkbox>

        <div class="pt-2">
            <x-sk.button type="submit" size="lg" block>Sign In</x-sk.button>
        </div>
    </form>

    @if (Route::has('register'))
        <p class="mt-8 text-center text-[15px] text-ink-2">
            New to {{ config('demoverse.brand') }}?
            <a href="{{ route('register') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline">Create an account</a>
        </p>
    @endif
</x-layouts.auth>
