@php
    $brand = config('demoverse.brand');
    $user = auth()->user();
@endphp

<x-layouts.public title="Contact" description="Get in touch with the {{ $brand }} team: questions, account help, partnerships or reports.">
    <x-marketing.page-hero eyebrow="Contact" icon="mail" title="Get in touch"
        lead="Questions, account trouble, partnership ideas or something to report: send us a message and the {{ $brand }} team will take a look." />

    <div class="container-dv grid gap-8 pb-20 pt-4 lg:grid-cols-12 lg:gap-10 lg:pb-24">
        <section class="card p-6 sm:p-8 lg:col-span-7" aria-labelledby="contact-form-title"
            x-data="{ sent: false, name: @js(old('name', $user?->name ?? '')), email: @js(old('email', $user?->email ?? '')) }">
            <h2 id="contact-form-title" class="font-display text-xl font-bold text-ink">Send a message</h2>
            <p class="mt-1 text-[15px] text-ink-2">All fields are required.</p>

            <div x-show="sent" x-cloak x-transition class="mt-5 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-[15px] text-success-ink" role="status">
                <x-lucide-circle-check class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
                <p><strong class="font-semibold">Message received.</strong> Thanks for reaching out. Your message has been saved for the team to review. You can send another one below.</p>
            </div>

            <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-6" data-dv-ajax data-dv-reset novalidate
                x-on:dv:success="sent = true; setTimeout(() => {
                    $el.querySelector('sakuga-input[name=name]').value = name;
                    $el.querySelector('sakuga-input[name=email]').value = email;
                    $el.querySelector('textarea').dispatchEvent(new Event('input'));
                }, 0)">
                @csrf

                <div class="grid gap-6 sm:grid-cols-2">
                    <x-sk.input name="name" label="Your name" :value="$user?->name" autocomplete="name" placeholder="Jane Doe" required />
                    <x-sk.input name="email" type="email" label="Email address" :value="$user?->email" autocomplete="email" placeholder="you@example.com" required
                        hint="We only use it to reply to you." />
                </div>

                <x-sk.radio name="topic" label="What is this about?" :options="$topics" :value="$selectedTopic" inline />

                <x-form.textarea name="message" label="Message" rows="7" maxlength="5000" required
                    placeholder="How can we help? If you're reporting something, include a link to the profile, project or listing." />

                <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-[13px] text-ink-2">
                        By sending this form you agree that we store your message as described in our
                        <a href="{{ route('privacy') }}" class="font-medium text-brand-700 underline underline-offset-2 hover:text-brand-900">Privacy Policy</a>.
                    </p>
                    <x-sk.button type="submit" class="shrink-0">Send Message</x-sk.button>
                </div>
            </form>
        </section>

        <aside class="space-y-5 lg:col-span-5" aria-label="Other ways to get help">
            @if ($contactEmail)
                <div class="card flex gap-4 p-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-lavender text-brand-700 ring-1 ring-brand-100">
                        <x-lucide-mail class="size-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-display text-base font-bold text-ink">Email us directly</h2>
                        <p class="mt-1 text-[15px] text-ink-2">Prefer your own email app? Write to</p>
                        <a href="mailto:{{ $contactEmail }}" class="mt-1 inline-block break-all font-semibold text-brand-700 underline underline-offset-2 hover:text-brand-900">{{ $contactEmail }}</a>
                    </div>
                </div>
            @endif

            <div class="card flex gap-4 p-6">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-lavender text-brand-700 ring-1 ring-brand-100">
                    <x-lucide-circle-help class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 class="font-display text-base font-bold text-ink">Check the FAQ first</h2>
                    <p class="mt-1 text-[15px] leading-relaxed text-ink-2">Answers about joining projects, commissions, payments, verification badges and privacy.</p>
                    <a href="{{ route('faq') }}" class="link-arrow mt-3">Read the FAQ <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                </div>
            </div>

            <div class="card flex gap-4 p-6">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-lavender text-brand-700 ring-1 ring-brand-100">
                    <x-lucide-flag class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 class="font-display text-base font-bold text-ink">Reporting a problem?</h2>
                    <p class="mt-1 text-[15px] leading-relaxed text-ink-2">
                        Choose <span class="font-semibold text-ink">"{{ \App\Models\ContactMessage::TOPICS['report'] }}"</span> and include a link to the
                        page in question and a short description of what happened.
                    </p>
                </div>
            </div>

            <div class="card flex gap-4 border-brand-200 bg-gradient-to-br from-white to-brand-50/70 p-6">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-700 shadow-soft ring-1 ring-brand-100">
                    <x-lucide-shield-check class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 class="font-display text-base font-bold text-ink">Never share passwords</h2>
                    <p class="mt-1 text-[15px] leading-relaxed text-ink-2">We will never ask for your password, two-factor codes or payment details. Don't include them in your message.</p>
                </div>
            </div>
        </aside>
    </div>
</x-layouts.public>
