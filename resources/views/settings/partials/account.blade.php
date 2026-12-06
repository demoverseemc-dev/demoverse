<x-dashboard.settings-section anchor="account" icon="mail" title="Account"
    description="Your sign-in details. Your account email is private and never shown on your profile.">
    {{-- Fortify returns an empty 200 for JSON callers, so the toast is shown from dv:success. --}}
    <form method="POST" action="{{ route('user-profile-information.update') }}" data-dv-ajax class="space-y-5"
        x-data="{ email: @js($user->email) }"
        x-on:dv:success="
            DV.toast('Account details updated');
            const next = $el.querySelector('sakuga-input[name=email]')?.value;
            if (next && next !== email) { DV.navigate(@js(route('verification.notice')), 1400); }
        ">
        @csrf
        @method('PUT')
        <div class="grid gap-5 md:grid-cols-2">
            <x-sk.input name="name" label="Display name" :value="$user->name" autocomplete="name" required />
            <x-sk.input name="email" type="email" label="Email address" :value="$user->email" autocomplete="email" required
                tooltip="If you change your email we'll send a verification link to the new address. You'll need to verify it before continuing." />
        </div>
        <p class="flex items-start gap-2 text-sm text-ink-2">
            <x-lucide-info class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" />
            Changing your email requires re-verification — you'll be asked to confirm the new address before using the app again.
        </p>
        <div class="flex justify-end">
            <x-sk.button type="submit">Save Changes</x-sk.button>
        </div>
    </form>
</x-dashboard.settings-section>
