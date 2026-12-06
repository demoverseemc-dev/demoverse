@php
    $confirmCodeError = $errors->getBag('confirmTwoFactorAuthentication')->first('code');
@endphp

<x-dashboard.settings-section anchor="security" icon="key-round" title="Security"
    description="Keep your account safe with a strong password and two-factor authentication.">

    {{-- Change password (Fortify user-password.update; empty 200 JSON → toast from dv:success) --}}
    <section aria-labelledby="password-title">
        <h3 id="password-title" class="font-display text-base font-bold text-ink">Change password</h3>
        <p class="mt-1 text-sm text-ink-2">Use at least 8 characters. A passphrase you don't use anywhere else works best.</p>
        <form method="POST" action="{{ route('user-password.update') }}" data-dv-ajax data-dv-reset class="mt-5 space-y-5"
            x-on:dv:success="DV.toast('Password updated')">
            @csrf
            @method('PUT')
            <x-sk.input name="current_password" type="password" label="Current password" autocomplete="current-password" required class="md:max-w-md" />
            <div class="grid gap-5 md:grid-cols-2">
                <x-sk.input name="password" type="password" label="New password" autocomplete="new-password" required />
                <x-sk.input name="password_confirmation" type="password" label="Confirm new password" autocomplete="new-password" required />
            </div>
            <div class="flex justify-end">
                <x-sk.button type="submit">Update Password</x-sk.button>
            </div>
        </form>
    </section>

    {{-- Two-factor authentication (Fortify routes; plain forms so password confirmation can redirect) --}}
    <section aria-labelledby="two-factor-title" class="mt-8 border-t border-line pt-8">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="max-w-xl">
                <h3 id="two-factor-title" class="font-display text-base font-bold text-ink">Two-factor authentication</h3>
                <p class="mt-1 text-sm leading-relaxed text-ink-2">
                    Add a second step at sign-in with a code from an authenticator app (1Password, Google Authenticator, Authy…).
                </p>
            </div>
            @if ($twoFactorConfirmed)
                <span class="badge badge-success"><x-lucide-shield-check class="size-3.5" aria-hidden="true" /> On</span>
            @elseif ($twoFactorEnabled)
                <span class="badge badge-warning">Setup in progress</span>
            @else
                <span class="badge badge-neutral">Off</span>
            @endif
        </div>

        @if (! $twoFactorEnabled)
            <form method="POST" action="{{ route('two-factor.enable') }}" class="mt-5">
                @csrf
                <x-sk.button type="submit" variant="secondary">Enable Two-Factor</x-sk.button>
                <p class="mt-3 text-xs text-ink-2">You may be asked to confirm your password first.</p>
            </form>
        @elseif (! $twoFactorConfirmed)
            <div class="mt-5 grid gap-6 rounded-2xl border border-brand-100 bg-brand-50 p-5 md:grid-cols-[auto_minmax(0,1fr)]">
                <div class="mx-auto w-fit rounded-2xl bg-white p-3 shadow-soft ring-1 ring-brand-100 md:mx-0" role="img" aria-label="QR code for your authenticator app">
                    {!! $qrCodeSvg !!}
                </div>
                <div class="min-w-0">
                    <p class="text-[15px] font-semibold text-ink">1. Scan this QR code with your authenticator app</p>
                    <p class="mt-1 text-sm text-ink-2">Can't scan it? Enter this setup key instead:</p>
                    <p class="mt-2 break-all rounded-xl border border-line bg-white px-3 py-2 font-mono text-sm font-semibold tracking-wider text-ink">{{ $setupKey }}</p>

                    <form method="POST" action="{{ route('two-factor.confirm') }}" class="mt-5">
                        @csrf
                        <p class="text-[15px] font-semibold text-ink">2. Enter the 6-digit code it shows</p>
                        <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-start">
                            <x-sk.input name="code" label="Authentication code" hide-label placeholder="123456" autocomplete="one-time-code" class="sm:max-w-[220px]" required />
                            <x-sk.button type="submit">Confirm</x-sk.button>
                        </div>
                        @if ($confirmCodeError)
                            <p class="field-error mt-2" role="alert">{{ $confirmCodeError }}</p>
                        @endif
                    </form>
                </div>
            </div>
            <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-ghost btn-sm">Cancel setup</button>
            </form>
        @else
            <div class="mt-5 rounded-2xl border border-line bg-surface-2 p-5">
                <h4 class="flex items-center gap-2 text-[15px] font-semibold text-ink">
                    <x-lucide-key-round class="size-4 text-brand-600" aria-hidden="true" /> Recovery codes
                </h4>
                <p class="mt-1 text-sm leading-relaxed text-ink-2">
                    Each code works once if you lose access to your authenticator app. Store them somewhere safe, like a password manager.
                </p>

                @if (count($recoveryCodes) > 0)
                    <ul class="mt-4 grid grid-cols-1 gap-2 rounded-xl border border-line bg-white p-4 font-mono text-sm font-semibold text-ink sm:grid-cols-2" aria-label="Recovery codes">
                        @foreach ($recoveryCodes as $code)
                            <li class="rounded-lg bg-surface-2 px-3 py-1.5 tracking-wide">{{ $code }}</li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}">
                            @csrf
                            <button type="submit" class="btn btn-outline btn-sm"><x-lucide-refresh-cw class="size-4" aria-hidden="true" /> Regenerate codes</button>
                        </form>
                        <a href="{{ route('settings.edit') }}#security" class="btn btn-ghost btn-sm">Hide codes</a>
                    </div>
                @else
                    <a href="{{ route('settings.edit', ['reveal' => 'recovery-codes']) }}#security" class="btn btn-outline btn-sm mt-4">
                        <x-lucide-eye class="size-4" aria-hidden="true" /> Show recovery codes
                    </a>
                    <p class="mt-2 text-xs text-ink-2">You'll be asked to confirm your password first.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-4"
                data-dv-confirm="Turn off two-factor authentication?" data-dv-confirm-body="Your account will be protected by your password only." data-dv-confirm-label="Turn off">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger-ghost btn-sm">Turn off two-factor</button>
            </form>
        @endif
    </section>

    {{-- Delete account --}}
    <section aria-labelledby="delete-title" class="mt-8 rounded-2xl border border-red-200 bg-red-50/60 p-5 sm:p-6">
        <h3 id="delete-title" class="flex items-center gap-2 font-display text-base font-bold text-danger-ink">
            <x-lucide-triangle-alert class="size-5" aria-hidden="true" /> Delete account
        </h3>
        <p class="mt-1 text-sm leading-relaxed text-ink-2">
            This permanently removes your profile, portfolio, projects you own, commission offerings, messages and uploaded images. This can't be undone.
        </p>
        <form method="POST" action="{{ route('settings.account.destroy') }}" data-dv-ajax class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-start"
            data-dv-confirm="Delete your account permanently?"
            data-dv-confirm-body="Everything you've created will be removed and you'll be signed out. This can't be undone."
            data-dv-confirm-label="Delete account">
            @csrf
            @method('DELETE')
            <x-sk.input name="password" type="password" label="Current password" autocomplete="current-password" required class="sm:max-w-xs sm:flex-1" />
            <button type="submit" class="btn btn-danger shrink-0 sm:mt-7">
                <x-lucide-trash-2 class="size-4" aria-hidden="true" /> Delete account
            </button>
        </form>
    </section>
</x-dashboard.settings-section>
