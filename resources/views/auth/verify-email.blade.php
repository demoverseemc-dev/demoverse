<x-layouts.auth title="Verify your email" heading="Check your inbox" subheading="One last step before you dive in.">
    @if (session('status') === 'verification-link-sent')
        <x-auth.status>A fresh verification link is on its way to your inbox.</x-auth.status>
    @endif

    <div class="card p-6 sm:p-7">
        <div class="flex items-start gap-4">
            <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <x-lucide-mail-check class="size-6" aria-hidden="true" />
            </span>
            <div class="min-w-0">
                <p class="text-[15px] leading-relaxed text-ink">
                    We sent a verification link to
                    <span class="break-all font-semibold">{{ auth()->user()->email }}</span>.
                </p>
                <p class="mt-2 text-[14.5px] leading-relaxed text-ink-2">
                    Click the link in that email to confirm it's really you. Once verified you can set up your profile, post projects and message other creators.
                </p>
            </div>
        </div>

        <ul class="mt-6 space-y-2.5 border-t border-line pt-5 text-[14px] text-ink-2">
            <li class="flex items-start gap-2.5">
                <x-lucide-clock class="mt-0.5 size-4 shrink-0 text-ink-3" aria-hidden="true" />
                <span>The link expires after {{ config('auth.verification.expire', 60) }} minutes.</span>
            </li>
            <li class="flex items-start gap-2.5">
                <x-lucide-inbox class="mt-0.5 size-4 shrink-0 text-ink-3" aria-hidden="true" />
                <span>Can't find it? Check your spam or promotions folder, or send a new link below.</span>
            </li>
        </ul>
    </div>

    @if (app()->isLocal() && config('mail.default') === 'log')
        <div class="mt-5 flex items-start gap-3 rounded-2xl border border-dashed border-brand-200 bg-lavender px-4 py-3.5 text-[13.5px] leading-relaxed text-ink-2">
            <x-lucide-terminal class="mt-0.5 size-[18px] shrink-0 text-brand-600" aria-hidden="true" />
            <p>
                <span class="font-semibold text-ink">Running locally?</span>
                Emails aren't really sent — the message (with your verification link) is written to
                <code class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[12.5px] text-brand-800 ring-1 ring-line">storage/logs/laravel.log</code>.
            </p>
        </div>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="mt-8">
        @csrf
        <x-sk.button type="submit" size="lg" block>Resend Verification Email</x-sk.button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-6 text-center">
        @csrf
        <p class="text-[15px] text-ink-2">
            Used the wrong email?
            <button type="submit" class="rounded font-semibold text-brand-700 hover:text-brand-800 hover:underline">Log out</button>
            and sign up again.
        </p>
    </form>
</x-layouts.auth>
