@php
    /** @var \App\Support\Entitlements $entitlements */
    $brand = config('demoverse.brand');
    $isPremium = $entitlements->isPremium();
    $free = $plans['free'];
    $premium = $plans['premium'];
    $faqs = [
        ['How do I pay?', 'Choose monthly or yearly, then pay on PayMongo\'s secure checkout with GCash, Maya or a debit/credit card. '.$brand.' never sees your card or wallet details.'],
        ['When does Premium start?', 'As soon as PayMongo confirms your payment — usually within seconds. You\'ll get a notification, and the badge appears next to your name.'],
        ['Does it renew automatically?', 'No. Payments are never taken automatically. We remind you 7, 3 and 1 day before Premium ends, and renewing early adds the new time on top of what you have left.'],
        ['What happens if Premium ends?', 'You move to the Free plan. Nothing is deleted: your projects, images and pins stay. If you\'re over the free storage allowance, new uploads pause until you free up space or renew. Your Premium settings come back when you renew.'],
        ['Can I cancel?', 'Yes, any time in Settings → Premium. You keep every benefit until the end of the period you paid for.'],
        ['What if something goes wrong with a payment?', 'Contact us from the Contact page with the reference shown in Settings → Premium. If a payment is refunded, the time it paid for is removed from your membership.'],
    ];
    $previewTabs = [
        'badge' => ['Badge', 'gem'],
        'storage' => ['Storage', 'hard-drive'],
        'analytics' => ['Analytics', 'chart-column'],
        'pins' => ['Pinned projects', 'pin'],
    ];
@endphp

<x-layouts.app title="Premium">
    <div x-data="{ interval: 'yearly' }" class="space-y-10 lg:space-y-14">
        {{-- Hero --}}
        <section class="dv-premium-gradient relative overflow-hidden rounded-[28px] px-6 py-10 text-white shadow-lift sm:px-10 sm:py-14">
            <div class="pointer-events-none absolute -right-20 -top-24 size-72 rounded-full bg-white/10 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-28 left-1/3 size-80 rounded-full bg-sky-300/20 blur-3xl" aria-hidden="true"></div>
            <div class="relative max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-sm font-semibold ring-1 ring-white/25">
                    <x-ui.premium-badge force :interactive="false" class="!size-4" /> {{ $brand }} Premium
                </p>
                <h1 class="mt-4 font-display text-[2.1rem] font-extrabold leading-[1.1] tracking-tight sm:text-5xl">More room for your best work.</h1>
                <p class="mt-4 max-w-xl text-[16px] leading-relaxed text-white/90 sm:text-lg">
                    {{ \App\Support\Entitlements::premiumStorageLabel() }} of storage, up to {{ $premium['pinned_projects'] }} pinned projects, advanced analytics and the diamond badge — from {{ $prices['monthly']['formatted'] }} a month.
                </p>

                @if ($isPremium)
                    <div class="mt-6 inline-flex flex-wrap items-center gap-3 rounded-2xl bg-white/15 px-4 py-3 ring-1 ring-white/25">
                        <x-lucide-circle-check class="size-5" aria-hidden="true" />
                        <span class="font-semibold">You're Premium until {{ $user->premium_expires_at->format('F j, Y') }}</span>
                        <a href="{{ route('settings.edit') }}#premium" class="text-sm font-semibold underline decoration-white/50 underline-offset-4 hover:decoration-white">Manage</a>
                    </div>
                @endif
            </div>
        </section>

        {{-- Plans --}}
        <section id="plans" class="scroll-mt-24" aria-labelledby="plans-title">
            <div class="flex flex-col items-center gap-4 text-center">
                <h2 id="plans-title" class="font-display text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Choose your plan</h2>
                <div class="inline-flex items-center gap-1 rounded-full border border-line bg-white p-1 shadow-soft" role="radiogroup" aria-label="Billing period">
                    <button type="button" role="radio" x-on:click="interval = 'monthly'" :aria-checked="interval === 'monthly' ? 'true' : 'false'"
                        class="rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                        :class="interval === 'monthly' ? 'bg-brand-600 text-white shadow-sm' : 'text-ink-2 hover:text-ink'">Monthly</button>
                    <button type="button" role="radio" x-on:click="interval = 'yearly'" :aria-checked="interval === 'yearly' ? 'true' : 'false'"
                        class="flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold transition-colors"
                        :class="interval === 'yearly' ? 'bg-brand-600 text-white shadow-sm' : 'text-ink-2 hover:text-ink'">
                        Yearly <span class="rounded-full px-2 py-0.5 text-[11px] font-bold" :class="interval === 'yearly' ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-700'">Save {{ $savings }}</span>
                    </button>
                </div>
            </div>

            <div class="mx-auto mt-8 grid max-w-4xl gap-5 md:grid-cols-2">
                {{-- Free --}}
                <article class="card flex flex-col p-6 sm:p-7">
                    <h3 class="font-display text-xl font-bold text-ink">Free</h3>
                    <p class="mt-1 text-sm text-ink-2">Everything you need to start sharing.</p>
                    <p class="mt-5 font-display text-4xl font-extrabold text-ink">₱0</p>
                    <ul class="mt-6 flex-1 space-y-3 text-[15px] text-ink">
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Unlimited project posts within storage</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> {{ \App\Support\Entitlements::bytes($free['storage_bytes']) }} total storage</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> {{ $free['pinned_projects'] }} pinned project</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Basic project analytics</li>
                    </ul>
                    <p class="mt-6 rounded-xl bg-surface-2 px-4 py-2.5 text-center text-sm font-semibold text-ink-2">
                        {{ $user ? ($isPremium ? 'Included with Premium' : 'Your current plan') : 'Free forever' }}
                    </p>
                </article>

                {{-- Premium --}}
                <article class="relative flex flex-col overflow-hidden rounded-[var(--radius-card,1.5rem)] border-2 border-brand-500 bg-white p-6 shadow-[0_24px_60px_-30px_rgb(109_40_217/0.55)] sm:p-7">
                    <span class="dv-premium-gradient absolute right-5 top-5 rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-white">Most popular</span>
                    <h3 class="flex items-center gap-2 font-display text-xl font-bold text-ink">Premium <x-ui.premium-badge force :interactive="false" /></h3>
                    <p class="mt-1 text-sm text-ink-2">For creators who post a lot and want to stand out.</p>
                    <p class="mt-5 flex items-baseline gap-1.5">
                        <span class="dv-premium-text font-display text-4xl font-extrabold" x-text="interval === 'yearly' ? @js($prices['yearly']['formatted']) : @js($prices['monthly']['formatted'])">{{ $prices['yearly']['formatted'] }}</span>
                        <span class="text-sm font-semibold text-ink-2" x-text="interval === 'yearly' ? '/ year' : '/ month'">/ year</span>
                    </p>
                    <p class="mt-1 h-5 text-sm text-emerald-700" x-text="interval === 'yearly' ? @js('About '.$prices['yearly']['per_month'].' a month — you save '.$savings) : ''"></p>
                    <ul class="mt-5 flex-1 space-y-3 text-[15px] text-ink">
                        <li class="flex gap-2.5"><x-lucide-gem class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Exclusive Premium diamond badge</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> {{ \App\Support\Entitlements::bytes($premium['storage_bytes']) }} total storage</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Pin up to {{ $premium['pinned_projects'] }} projects</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Advanced analytics: daily trends, visitors, growth</li>
                        <li class="flex gap-2.5"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-brand-600" aria-hidden="true" /> Early access to new features</li>
                    </ul>

                    <div class="mt-6">
                        @guest
                            <x-sk.button :href="route('register')" block>Create an account to upgrade</x-sk.button>
                            <p class="mt-2 text-center text-sm text-ink-2">Already a member? <a href="{{ route('login') }}" class="font-semibold text-brand-700 hover:underline">Sign in</a></p>
                        @else
                            @if ($paymentsReady)
                                <form method="POST" action="{{ route('premium.checkout') }}" data-dv-ajax>
                                    @csrf
                                    <input type="hidden" name="interval" :value="interval" value="yearly">
                                    <x-sk.button type="submit" block>{{ $isPremium ? 'Renew Premium' : 'Upgrade to Premium' }}</x-sk.button>
                                    <p class="mt-1 text-center text-sm text-danger-ink" data-error-for="interval"></p>
                                </form>
                                <p class="mt-2 flex items-center justify-center gap-1.5 text-center text-xs text-ink-2">
                                    <x-lucide-lock class="size-3.5" aria-hidden="true" /> Secure checkout by PayMongo · GCash, Maya or card
                                </p>
                            @else
                                <p class="rounded-xl border border-dashed border-brand-200 bg-brand-50/60 px-4 py-3 text-center text-sm font-medium text-brand-800" role="status">
                                    Checkout opens soon — online payments are still being set up.
                                </p>
                            @endif
                        @endguest
                    </div>
                </article>
            </div>
            <p class="mt-4 text-center text-xs text-ink-2">*Unlimited posts as long as your files fit in your storage. Prices in Philippine pesos (PHP).</p>
        </section>

        {{-- Interactive previews --}}
        <section x-data="{ preview: 'badge' }" aria-labelledby="preview-title" class="card overflow-hidden">
            <div class="grid grid-cols-[minmax(0,1fr)] md:grid-cols-[260px_minmax(0,1fr)]">
                <div class="border-b border-line p-5 md:border-b-0 md:border-r">
                    <h2 id="preview-title" class="font-display text-lg font-bold text-ink">See what you get</h2>
                    <div class="mt-4 flex gap-2 overflow-x-auto md:flex-col" role="tablist" aria-label="Premium previews">
                        @foreach ($previewTabs as $key => [$label, $icon])
                            <button type="button" role="tab" id="preview-tab-{{ $key }}" aria-controls="preview-panel-{{ $key }}"
                                x-on:click="preview = @js($key)" :aria-selected="preview === @js($key) ? 'true' : 'false'"
                                class="flex shrink-0 items-center gap-2.5 rounded-xl px-3 py-2.5 text-left text-sm font-semibold transition-colors"
                                :class="preview === @js($key) ? 'bg-brand-100 text-brand-800' : 'text-ink-2 hover:bg-surface-2 hover:text-ink'">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" /> {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="min-h-[240px] bg-gradient-to-br from-brand-50/60 to-white p-6 sm:p-8">
                    <div id="preview-panel-badge" role="tabpanel" aria-labelledby="preview-tab-badge" x-show="preview === 'badge'">
                        <p class="text-sm text-ink-2">Your name, everywhere it appears — profiles, projects, messages and notifications:</p>
                        <div class="mt-5 flex max-w-sm items-center gap-3 rounded-2xl border border-line bg-white p-4 shadow-soft">
                            @if ($user)
                                <x-ui.avatar :user="$user" size="md" />
                            @else
                                <span class="grid size-11 place-items-center rounded-full bg-gradient-to-br from-brand-300 to-brand-600 font-display font-bold text-white" aria-hidden="true">YN</span>
                            @endif
                            <div class="min-w-0">
                                <p class="flex items-center gap-1.5 font-semibold text-ink">{{ $user?->name ?? 'Your Name' }} <x-ui.premium-badge force /></p>
                                <p class="text-sm text-ink-2">{{ '@'.($user?->username ?? 'yourname') }}</p>
                            </div>
                        </div>
                        <p class="mt-3 text-xs text-ink-2">Tap or hover the diamond to see its label. It shows alongside the staff verified badge.</p>
                    </div>

                    <div id="preview-panel-storage" role="tabpanel" aria-labelledby="preview-tab-storage" x-show="preview === 'storage'" x-cloak>
                        <p class="text-sm text-ink-2">Room for full-resolution artwork, covers and project images.</p>
                        <div class="mt-5 max-w-md space-y-4">
                            @foreach ([['Free', $free['storage_bytes'], 'bg-ink-2/40'], ['Premium', $premium['storage_bytes'], 'dv-premium-gradient']] as [$label, $bytes, $bar])
                                <div>
                                    <div class="flex justify-between text-sm font-semibold text-ink"><span>{{ $label }}</span><span>{{ \App\Support\Entitlements::bytes($bytes) }}</span></div>
                                    <div class="mt-1.5 h-3 rounded-full bg-surface-2 ring-1 ring-line"><div class="h-full rounded-full {{ $bar }}" style="width: {{ round($bytes / $premium['storage_bytes'] * 100, 1) }}%"></div></div>
                                </div>
                            @endforeach
                            @if ($user)
                                <p class="text-sm text-ink-2">You're using <strong class="text-ink">{{ \App\Support\Entitlements::bytes($entitlements->storageUsed()) }}</strong> today.</p>
                            @endif
                        </div>
                    </div>

                    <div id="preview-panel-analytics" role="tabpanel" aria-labelledby="preview-tab-analytics" x-show="preview === 'analytics'" x-cloak>
                        <p class="text-sm text-ink-2">Free shows your totals. Premium adds daily, weekly and monthly trends, unique visitors, profile visits, follower growth, engagement and your top projects — all from real views.</p>
                        <div class="mt-5 grid max-w-lg grid-cols-3 gap-3 text-center">
                            @foreach (['Daily trends', 'Unique visitors', 'Follower growth'] as $label)
                                <div class="rounded-2xl border border-line bg-white px-3 py-4 shadow-soft">
                                    <x-lucide-trending-up class="mx-auto size-5 text-brand-600" aria-hidden="true" />
                                    <p class="mt-2 text-xs font-semibold text-ink">{{ $label }}</p>
                                </div>
                            @endforeach
                        </div>
                        @auth
                            <a href="{{ route('analytics.index') }}" class="link-arrow mt-4 inline-flex">Open your analytics</a>
                        @endauth
                    </div>

                    <div id="preview-panel-pins" role="tabpanel" aria-labelledby="preview-tab-pins" x-show="preview === 'pins'" x-cloak>
                        <p class="text-sm text-ink-2">Pinned projects appear first on your profile. Free members can pin {{ $free['pinned_projects'] }}; Premium members can pin {{ $premium['pinned_projects'] }}.</p>
                        <div class="mt-5 flex max-w-lg flex-wrap gap-2">
                            @for ($i = 1; $i <= $premium['pinned_projects']; $i++)
                                <span @class(['inline-flex items-center gap-1.5 rounded-xl px-3 py-2 text-sm font-semibold', 'bg-brand-600 text-white' => $i <= $free['pinned_projects'], 'border border-brand-200 bg-white text-brand-800' => $i > $free['pinned_projects']])>
                                    <x-lucide-pin class="size-3.5" aria-hidden="true" /> Pin {{ $i }}
                                </span>
                            @endfor
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Comparison --}}
        <section aria-labelledby="compare-title">
            <h2 id="compare-title" class="font-display text-2xl font-extrabold tracking-tight text-ink">Free vs Premium</h2>
            <div class="mt-5 overflow-x-auto rounded-2xl border border-line bg-white">
                <table class="w-full text-left text-sm sm:min-w-[520px] sm:text-[15px]">
                    <thead>
                        <tr class="border-b border-line bg-surface-2/60 text-sm">
                            <th scope="col" class="px-3.5 py-3 sm:px-5 font-semibold text-ink-2">Feature</th>
                            <th scope="col" class="px-3.5 py-3 sm:px-5 font-semibold text-ink">Free</th>
                            <th scope="col" class="px-3.5 py-3 sm:px-5 font-semibold text-brand-800">Premium</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($features as $feature)
                            <tr>
                                <th scope="row" class="px-3.5 py-3.5 sm:px-5 font-medium text-ink">
                                    {{ $feature['label'] }}
                                    @unless ($feature['available'])
                                        <span class="badge badge-neutral ml-1.5 !py-0.5 !text-[11px]">Coming soon</span>
                                    @endunless
                                </th>
                                @foreach (['free', 'premium'] as $plan)
                                    <td class="px-3.5 py-3.5 sm:px-5 text-ink-2">
                                        @if ($feature[$plan] === true)
                                            <x-lucide-check class="size-5 text-brand-600" aria-hidden="true" /><span class="sr-only">Included</span>
                                        @elseif ($feature[$plan] === false)
                                            <x-lucide-minus class="size-5 text-ink-2/50" aria-hidden="true" /><span class="sr-only">Not included</span>
                                        @else
                                            {{ $feature[$plan] }}
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if (collect($features)->contains(fn ($feature) => ! $feature['available']))
                <p class="mt-3 text-sm text-ink-2">“Coming soon” features are on the way and will be included in Premium when they launch — they aren't part of today's price.</p>
            @endif
        </section>

        {{-- FAQ --}}
        <section aria-labelledby="faq-title" class="mx-auto max-w-3xl">
            <h2 id="faq-title" class="font-display text-2xl font-extrabold tracking-tight text-ink">Questions</h2>
            <div class="mt-5 divide-y divide-line rounded-2xl border border-line bg-white">
                @foreach ($faqs as [$question, $answer])
                    <details class="group px-5 py-4 [&_summary::-webkit-details-marker]:hidden">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-ink">
                            {{ $question }}
                            <x-lucide-chevron-down class="size-5 shrink-0 text-ink-2 transition-transform group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p class="mt-2.5 text-[15px] leading-relaxed text-ink-2">{{ $answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.app>
