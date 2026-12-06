@php
    $brand = config('demoverse.brand');
    $features = [
        ['icon' => 'images', 'title' => 'Showcase your portfolio', 'text' => 'Build a profile with your best work, your skills and your availability, so collaborators and clients can see what you do at a glance.'],
        ['icon' => 'folder-kanban', 'title' => 'Start or join projects', 'text' => 'Post a game, animation or art project, describe the roles you need and track its progress from concept to release.'],
        ['icon' => 'handshake', 'title' => 'Find teammates', 'text' => 'Request to join open projects or review requests to yours. Owners decide who joins, and team members can be given edit rights.'],
        ['icon' => 'palette', 'title' => 'Offer commissions', 'text' => 'List the custom work you accept, with your own price range and turnaround. Clients send requests that you can accept, decline or complete.'],
        ['icon' => 'message-circle', 'title' => 'Talk directly', 'text' => 'Message other creators one-to-one to discuss a project, a commission or a collaboration without leaving the platform.'],
        ['icon' => 'bell', 'title' => 'Stay in the loop', 'text' => 'Get notified about new followers, collaboration requests, messages and commission updates, in-app or by email if you choose.'],
    ];
    $steps = [
        ['title' => 'Create your profile', 'text' => 'Add your creative role, skills and a few portfolio pieces. A complete profile makes your requests far more likely to be accepted.'],
        ['title' => 'Find or post a project', 'text' => 'Browse projects by category and skill, or publish your own with the roles you are looking for and a maximum team size.'],
        ['title' => 'Request and review', 'text' => 'Send a short note explaining what you would bring. The project owner accepts or declines, and both sides are notified.'],
        ['title' => 'Build it together', 'text' => 'Accepted members appear on the project team. Use messages to coordinate, and keep the project page updated as you progress.'],
    ];
@endphp

<x-layouts.public title="About" description="Learn what {{ $brand }} is for: a creative hub where animators, game developers and digital artists share projects, find teammates and showcase their work.">
    <x-marketing.page-hero eyebrow="About {{ $brand }}" icon="sparkles" title="A home for creative collaboration"
        lead="{{ $brand }} brings animators, game developers and digital artists together to share what they are making, find the right people to make it with, and get their work seen." />

    <div class="container-dv space-y-16 pb-20 pt-4 sm:space-y-20 lg:pb-24">
        {{-- Mission --}}
        <section class="grid gap-8 lg:grid-cols-12 lg:gap-12" aria-labelledby="mission-title">
            <div class="lg:col-span-5">
                <h2 id="mission-title" class="section-title">Our mission</h2>
                <p class="mt-4 font-display text-2xl font-bold leading-snug tracking-[-0.02em] text-ink sm:text-[1.7rem]">
                    Great creative work is rarely made alone. We want finding the right collaborator to be as easy as sharing your art.
                </p>
            </div>
            <div class="prose-dv text-[16.5px] text-ink-2 lg:col-span-7">
                <p>
                    Independent creators often have a project in mind but are missing one or two people to finish it: an animator for a trailer,
                    a 3D artist for an environment, a programmer to turn a prototype into a game. Those people exist, but they are scattered
                    across forums, social feeds and chat servers.
                </p>
                <p>
                    {{ $brand }} gives that search a single, focused place. Every profile, project and commission listing is built around what
                    creators actually need to decide whether to work together: real work samples, clear roles and honest availability.
                </p>
                <p>
                    We keep the platform simple, respectful and free of noise. There are no public popularity scores for artists, and you stay in
                    control of what is visible on your profile.
                </p>
            </div>
        </section>

        {{-- What you can do --}}
        <section aria-labelledby="features-title">
            <x-ui.section-heading id="features-title" title="What you can do here" />
            <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($features as $feature)
                    <li class="card h-full p-6">
                        <span class="grid size-12 place-items-center rounded-2xl bg-lavender text-brand-600 ring-1 ring-brand-100">
                            <x-dynamic-component :component="'lucide-'.$feature['icon']" class="size-6" aria-hidden="true" />
                        </span>
                        <h3 class="mt-4 font-display text-lg font-bold text-ink">{{ $feature['title'] }}</h3>
                        <p class="mt-2 text-[15px] leading-relaxed text-ink-2">{{ $feature['text'] }}</p>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- How collaboration works --}}
        <section aria-labelledby="how-title">
            <x-ui.section-heading id="how-title" title="How collaboration works" />
            <ol class="grid gap-5 md:grid-cols-2 lg:grid-cols-4">
                @foreach ($steps as $step)
                    <li class="card relative h-full overflow-hidden p-6">
                        <span class="decor absolute -right-2 -top-5 font-display text-[88px] font-extrabold leading-none text-brand-50" aria-hidden="true">{{ $loop->iteration }}</span>
                        <span class="relative grid size-9 place-items-center rounded-full bg-brand-600 font-display text-sm font-bold text-white shadow-soft">
                            <span class="sr-only">Step </span>{{ $loop->iteration }}
                        </span>
                        <h3 class="relative mt-4 font-display text-lg font-bold text-ink">{{ $step['title'] }}</h3>
                        <p class="relative mt-2 text-[15px] leading-relaxed text-ink-2">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Payments + trust --}}
        <section class="grid gap-5 lg:grid-cols-2" aria-label="Payments and trust">
            <div class="card flex gap-4 border-brand-200 bg-gradient-to-br from-white to-brand-50/70 p-6 sm:p-7">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-white text-brand-700 shadow-soft ring-1 ring-brand-100">
                    <x-lucide-credit-card class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">We do not process payments</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">
                        {{ $brand }} helps you meet, agree on scope and track commission requests, but no money moves through the platform.
                        Prices on commission listings are set by artists as a guide. Any payment is arranged directly between you and the other
                        person, so agree on terms in writing and only pay through a method you trust.
                    </p>
                </div>
            </div>
            <div class="card flex gap-4 p-6 sm:p-7">
                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-lavender text-brand-700 ring-1 ring-brand-100">
                    <x-lucide-badge-check class="size-5" aria-hidden="true" />
                </span>
                <div>
                    <h2 class="font-display text-lg font-bold text-ink">Badges you can trust</h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-ink-2">
                        The verification badge is only granted by our staff after a manual review; it can't be bought or self-assigned.
                        Accounts and content created to demonstrate the platform are clearly labelled <span class="badge badge-neutral !px-2 !py-0.5 !text-[11px]">Demo</span>.
                    </p>
                    <a href="{{ route('faq') }}" class="link-arrow mt-3">Read the FAQ <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                </div>
            </div>
        </section>

        <x-marketing.cta-banner icon="sparkles" heading-id="about-cta-title" title="Ready to make something together?"
            text="Browse open projects, or create your profile and let collaborators find you.">
            @auth
                <x-sk.button class="sk-light" :href="route('projects.create')">Create a Project →</x-sk.button>
            @else
                <x-sk.button class="sk-light" :href="route('register')">Sign Up Today →</x-sk.button>
            @endauth
            <a href="{{ route('projects.index') }}" class="btn border border-white/50 text-white hover:bg-white/10">Explore Projects</a>
        </x-marketing.cta-banner>
    </div>
</x-layouts.public>
