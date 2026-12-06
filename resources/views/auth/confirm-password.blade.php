<x-layouts.auth title="Confirm your password" heading="Confirm it's you" subheading="This is a secure area of your account. Please confirm your password before continuing.">
    <form method="POST" action="{{ route('password.confirm.store') }}" class="space-y-5" novalidate>
        @csrf

        <x-sk.input name="password" label="Password" type="password" autocomplete="current-password" placeholder="Your password" required />

        <div class="pt-2">
            <x-sk.button type="submit" size="lg" block>Confirm Password</x-sk.button>
        </div>
    </form>

    <div class="mt-8 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-[15px]">
        <a href="{{ route('dashboard') }}" class="font-semibold text-brand-700 hover:text-brand-800 hover:underline">Cancel and return to your dashboard</a>
    </div>
</x-layouts.auth>
