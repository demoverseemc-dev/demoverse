@php
    $brand = config('demoverse.brand');
    $maxMb = (int) round(config('demoverse.uploads.max_kb', 8192) / 1024);
    $mimes = collect(config('demoverse.uploads.mimes', []))->reject(fn ($mime) => $mime === 'jpeg')->map(fn ($mime) => strtoupper($mime))->join(', ', ' and ');

    $groups = [
        'Getting started' => [
            [
                'q' => "What is {$brand}?",
                'a' => ["{$brand} is a creative collaboration platform for animators, game developers and digital artists. You can build a portfolio profile, publish projects and recruit teammates, request to join other people's projects, offer commissions and message other creators directly."],
            ],
            [
                'q' => 'Do I need an account to browse?',
                'a' => ['No. Anyone can browse public projects, artist profiles and commission listings. You need a free account with a verified email address to publish anything, follow artists, save projects, send messages or make requests.'],
            ],
            [
                'q' => 'How do I join a project?',
                'a' => ['Open a project that is marked "Open" and still has free team slots, then send a collaboration request with a short note about what you would bring. The project owner is notified and can accept or decline. If accepted, you are added to the team and the project appears in your dashboard.'],
            ],
            [
                'q' => 'Which images can I upload?',
                'a' => ["You can upload {$mimes} images of up to {$maxMb} MB each for your avatar, cover, portfolio, projects and commission listings. Large images are resized in your browser before upload. Only upload work you created or have permission to share."],
            ],
        ],
        'Commissions & payments' => [
            [
                'q' => 'How do commissions work?',
                'a' => ['Artists can publish commission listings describing what they offer, a price range and an estimated delivery time. Clients send a request with their brief; the artist can accept, decline or mark it in progress and completed. Both sides are notified at every step, and the request has its own page to keep track of status.'],
            ],
            [
                'q' => "Does {$brand} process payments?",
                'a' => ["No. {$brand} does not process, hold or guarantee any payment, and we never ask for card or bank details. Prices on listings are a guide set by the artist. Payment is agreed and made directly between client and artist, outside the platform, so agree on scope, price and deadlines in writing before any work starts."],
            ],
        ],
        'Trust & safety' => [
            [
                'q' => 'What does the verification badge mean?',
                'a' => [
                    "The verification badge means our staff manually reviewed the account and confirmed it belongs to the creator it represents. It is granted only by the {$brand} team; it can't be bought, requested through a setting, or earned automatically through followers or activity.",
                    'The badge confirms identity, not quality, and it may be removed if an account breaks the Terms of Service. Accounts without a badge are not untrustworthy; most creators simply have not been reviewed.',
                ],
            ],
            [
                'q' => 'Is my email address shown to other people?',
                'a' => ['No. The email address you sign in with is private and is never displayed on your profile or anywhere else on the site. If you want people to contact you by email, you can add a separate public contact address in your profile and choose to show it. Otherwise, people can reach you through direct messages, which you can limit in your privacy settings.'],
            ],
            [
                'q' => 'What does the "Demo" label mean?',
                'a' => ['Some accounts, projects and artwork were created to demonstrate how the platform works. They are always marked with a "Demo" label next to the creator\'s name. They are not real people or real job offers, so please don\'t send them commission requests expecting a reply.'],
            ],
            [
                'q' => 'How do I report content or a user?',
                'a' => ["Use the contact form and choose \"Report content or a user\". Include a link to the profile, project or listing and a short description of the problem. Reports are stored for the {$brand} team to review, and we may remove content or restrict accounts that break the Terms of Service. If someone is in immediate danger, contact your local emergency services first."],
            ],
        ],
        'Your account' => [
            [
                'q' => 'Can I keep my profile or projects private?',
                'a' => ['Yes. You can hide your profile from artist discovery in your privacy settings. Projects can be public, unlisted (only people with the link can open them) or private (only you and your team). Drafts are never shown to anyone else until you publish them.'],
            ],
            [
                'q' => 'How do I delete my account?',
                'a' => ['Go to Settings and use the delete account option at the bottom of the page. This permanently deletes your account together with your profile, your portfolio and the projects you own. It can\'t be undone, so save a copy of anything you want to keep first.'],
            ],
        ],
    ];
@endphp

<x-layouts.public title="FAQ" description="Answers to common questions about {{ $brand }}: joining projects, commissions, payments, verification badges, privacy and reporting.">
    <x-marketing.page-hero eyebrow="Help centre" icon="circle-help" title="Frequently asked questions"
        lead="Quick answers about how {{ $brand }} works. Can't find what you're looking for? Send us a message." />

    <div class="container-dv grid gap-10 pb-20 pt-4 lg:grid-cols-12 lg:gap-12 lg:pb-24">
        <nav class="lg:col-span-3" aria-label="FAQ sections">
            <div class="lg:sticky lg:top-24">
                <p class="eyebrow mb-3">Topics</p>
                <ul class="flex flex-wrap gap-2 lg:flex-col lg:gap-1">
                    @foreach ($groups as $group => $items)
                        <li>
                            <a href="#{{ Str::slug($group) }}" class="chip lg:!flex lg:!rounded-xl lg:!border-transparent lg:!bg-transparent lg:!px-3 lg:!py-2 lg:text-[14.5px] lg:hover:!bg-brand-50">
                                {{ $group }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </nav>

        <div class="space-y-12 lg:col-span-9">
            @foreach ($groups as $group => $items)
                <section id="{{ Str::slug($group) }}" class="scroll-mt-28" aria-labelledby="{{ Str::slug($group) }}-title">
                    <h2 id="{{ Str::slug($group) }}-title" class="section-title mb-5">{{ $group }}</h2>
                    <div class="space-y-3">
                        @foreach ($items as $item)
                            <details class="group card overflow-hidden transition-colors open:border-brand-200 open:shadow-lift" @if ($loop->parent->first && $loop->first) open @endif>
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-4 font-display text-[16.5px] font-bold text-ink transition-colors hover:text-brand-700 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-brand-500 sm:px-6 sm:py-5 [&::-webkit-details-marker]:hidden">
                                    <span>{{ $item['q'] }}</span>
                                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-lavender text-brand-600 transition-transform duration-200 group-open:rotate-180" aria-hidden="true">
                                        <x-lucide-chevron-down class="size-4" />
                                    </span>
                                </summary>
                                <div class="space-y-3 border-t border-line px-5 pb-5 pt-4 text-[15.5px] leading-relaxed text-ink-2 sm:px-6">
                                    @foreach ($item['a'] as $paragraph)
                                        <p>{{ $paragraph }}</p>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </div>
                </section>
            @endforeach

            <div class="card flex flex-col items-start gap-4 border-brand-200 bg-gradient-to-br from-white to-brand-50/70 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-700 shadow-soft ring-1 ring-brand-100">
                        <x-lucide-life-buoy class="size-5" aria-hidden="true" />
                    </span>
                    <div>
                        <h2 class="font-display text-lg font-bold text-ink">Still have a question?</h2>
                        <p class="text-[15px] text-ink-2">Send us a message and we'll take a look.</p>
                    </div>
                </div>
                <a href="{{ route('contact') }}" class="btn btn-primary">
                    <x-lucide-mail class="size-4" aria-hidden="true" /> Contact us
                </a>
            </div>
        </div>
    </div>
</x-layouts.public>
