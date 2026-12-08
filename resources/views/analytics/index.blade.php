@php
    /**
     * @var array<string, int> $totals
     * @var array<string, mixed>|null $report
     */
    $changeText = function (?float $change): ?string {
        if ($change === null) {
            return null;
        }

        return ($change > 0 ? '+' : '').rtrim(rtrim(number_format($change, 1), '0'), '.').'% vs previous period';
    };

    if ($report) {
        $series = $report['series'];
        $peak = max(1, collect($series)->max(fn ($day) => $day['project_views'] + $day['profile_views']));
        // A "nice" axis top: 1, 2 or 5 × a power of ten at or above the busiest day.
        $magnitude = 10 ** max(0, (int) floor(log10($peak)));
        $axisMax = collect([1, 2, 5, 10])->map(fn ($step) => $step * $magnitude)->first(fn ($value) => $value >= $peak);
        $labelEvery = match (true) {
            count($series) <= 7 => 1,
            count($series) <= 30 => 5,
            default => 15,
        };
    }
@endphp

<x-layouts.app title="Analytics">
    <div class="space-y-8">
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="eyebrow">Your studio</p>
                <h1 class="mt-2 font-display text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">Analytics</h1>
                <p class="mt-2 text-[15px] text-ink-2">How people find and engage with your projects and profile. Views are counted once per visitor per day; your own visits are never counted.</p>
            </div>
            @if ($advanced)
                <nav aria-label="Date range" class="inline-flex shrink-0 rounded-full border border-line bg-white p-1 shadow-soft">
                    @foreach ($ranges as $range)
                        <a href="{{ route('analytics.index', ['range' => $range]) }}"
                            @if ($report['days'] === $range) aria-current="true" @endif
                            @class(['rounded-full px-3.5 py-1.5 text-sm font-semibold', 'bg-brand-600 text-white' => $report['days'] === $range, 'text-ink-2 hover:text-ink' => $report['days'] !== $range])>
                            {{ $range }} days
                        </a>
                    @endforeach
                </nav>
            @endif
        </header>

        {{-- All-time totals (every plan) --}}
        <section aria-labelledby="totals-title">
            <h2 id="totals-title" class="sr-only">All-time totals</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.stat :value="$totals['project_views']" label="Project views (all time)" icon="eye" />
                <x-ui.stat :value="$totals['profile_views']" label="Profile visits (all time)" icon="user-round" />
                <x-ui.stat :value="$totals['saves']" label="Times your projects were saved" icon="bookmark" />
                <x-ui.stat :value="$totals['followers']" label="Followers" icon="users" />
            </div>
            <p class="mt-3 text-sm text-ink-2">Likes and comments aren't part of {{ config('demoverse.brand') }} yet, so saves and follows are used to measure engagement.</p>
        </section>

        @if (! $advanced)
            <section class="dv-premium-gradient relative overflow-hidden rounded-[24px] p-6 text-white sm:p-8" aria-labelledby="upsell-title">
                <div class="max-w-2xl">
                    <h2 id="upsell-title" class="flex items-center gap-2 font-display text-xl font-extrabold sm:text-2xl">
                        See the full picture with Premium <x-ui.premium-badge force :interactive="false" />
                    </h2>
                    <p class="mt-2 text-[15px] leading-relaxed text-white/90">
                        Daily, weekly and monthly trends, unique visitors, profile visits, follower growth, engagement rate and your top-performing projects — built from the same real views counted above.
                    </p>
                    <a href="{{ route('premium.show') }}" class="btn mt-5 bg-white text-brand-800 hover:bg-brand-50"><x-lucide-gem class="size-4" aria-hidden="true" /> Explore Premium</a>
                </div>
            </section>
        @else
            @php
                $summary = $report['summary'];
            @endphp
            <section aria-labelledby="period-title" class="space-y-5">
                <h2 id="period-title" class="font-display text-xl font-bold text-ink">
                    Last {{ $report['days'] }} days
                    <span class="ml-1 text-sm font-medium text-ink-2">{{ $report['start']->format('M j') }} – {{ $report['end']->format('M j, Y') }}</span>
                </h2>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ([
                        ['views', 'Total views', 'eye'],
                        ['visitors', 'Unique visitors', 'users-round'],
                        ['profile_views', 'Profile visits', 'user-round'],
                        ['new_followers', 'New followers', 'user-plus'],
                    ] as [$key, $label, $icon])
                        <div class="card p-5">
                            <p class="flex items-center gap-2 text-sm font-medium text-ink-2"><x-dynamic-component :component="'lucide-'.$icon" class="size-4 text-brand-600" aria-hidden="true" /> {{ $label }}</p>
                            <p class="mt-2 font-display text-3xl font-extrabold leading-none text-ink">{{ number_format($summary[$key]) }}</p>
                            @if ($text = $changeText($report['change'][$key]))
                                <p class="mt-2 flex items-center gap-1 text-xs font-semibold text-ink-2">
                                    <x-dynamic-component :component="$report['change'][$key] >= 0 ? 'lucide-trending-up' : 'lucide-trending-down'" class="size-3.5" aria-hidden="true" /> {{ $text }}
                                </p>
                            @else
                                <p class="mt-2 text-xs text-ink-2">No earlier data to compare</p>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Daily views: project + profile, stacked. Per-day hover/focus tooltip; table view below. --}}
                <div class="card p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-semibold text-ink">Daily views</h3>
                        <ul class="flex items-center gap-4 text-sm text-ink-2" aria-label="Legend">
                            <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-[#7c3aed]" aria-hidden="true"></span> Project views</li>
                            <li class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-[#0ea5e9]" aria-hidden="true"></span> Profile visits</li>
                        </ul>
                    </div>

                    <div class="mt-5 grid grid-cols-[auto_minmax(0,1fr)] gap-x-2">
                        {{-- Y axis --}}
                        <div class="relative h-52 w-8 text-right text-[11px] text-ink-2" aria-hidden="true">
                            <span class="absolute right-0 top-0 -translate-y-1/2">{{ number_format($axisMax) }}</span>
                            <span class="absolute right-0 top-1/2 -translate-y-1/2">{{ number_format($axisMax / 2) }}</span>
                            <span class="absolute bottom-0 right-0 translate-y-1/2">0</span>
                        </div>
                        <div class="relative h-52">
                            <div class="pointer-events-none absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                                <span class="border-t border-dashed border-line"></span>
                                <span class="border-t border-dashed border-line"></span>
                                <span class="border-t border-line"></span>
                            </div>
                            <ol class="relative flex h-full items-end {{ count($series) > 45 ? 'gap-px' : 'gap-0.5 sm:gap-1' }}" aria-label="Daily views, {{ $report['start']->format('M j') }} to {{ $report['end']->format('M j') }}">
                                @foreach ($series as $index => $day)
                                    @php
                                        $total = $day['project_views'] + $day['profile_views'];
                                        $projectHeight = $day['project_views'] / $axisMax * 100;
                                        $profileHeight = $day['profile_views'] / $axisMax * 100;
                                        $alignRight = $index > count($series) / 2;
                                    @endphp
                                    <li class="group relative flex h-full min-w-0 flex-1 flex-col justify-end" tabindex="0"
                                        aria-label="{{ $day['label'] }}: {{ $day['project_views'] }} project {{ \Illuminate\Support\Str::plural('view', $day['project_views']) }}, {{ $day['profile_views'] }} profile {{ \Illuminate\Support\Str::plural('visit', $day['profile_views']) }}">
                                        <span class="absolute inset-0 rounded-md group-hover:bg-brand-50/70 group-focus-visible:bg-brand-50/70" aria-hidden="true"></span>
                                        @if ($day['profile_views'] > 0)
                                            <span class="relative rounded-t-[4px] bg-[#0ea5e9] {{ $day['project_views'] > 0 ? 'mb-[2px]' : '' }}" style="height: {{ $profileHeight }}%" aria-hidden="true"></span>
                                        @endif
                                        @if ($day['project_views'] > 0)
                                            <span @class(['relative bg-[#7c3aed]', 'rounded-t-[4px]' => $day['profile_views'] === 0]) style="height: {{ $projectHeight }}%" aria-hidden="true"></span>
                                        @endif
                                        <span @class([
                                            'pointer-events-none absolute bottom-full z-10 mb-2 hidden w-max rounded-xl border border-line bg-white px-3 py-2 text-left text-xs shadow-lift group-hover:block group-focus-visible:block',
                                            'right-0' => $alignRight,
                                            'left-0' => ! $alignRight,
                                        ]) aria-hidden="true">
                                            <span class="block font-semibold text-ink">{{ $day['label'] }} · {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('view', $total) }}</span>
                                            <span class="mt-1 flex items-center gap-1.5 text-ink-2"><span class="size-2 rounded-[2px] bg-[#7c3aed]"></span> {{ number_format($day['project_views']) }} project</span>
                                            <span class="flex items-center gap-1.5 text-ink-2"><span class="size-2 rounded-[2px] bg-[#0ea5e9]"></span> {{ number_format($day['profile_views']) }} profile</span>
                                            @if ($day['followers'] > 0)
                                                <span class="flex items-center gap-1.5 text-ink-2">+{{ $day['followers'] }} {{ \Illuminate\Support\Str::plural('follower', $day['followers']) }}</span>
                                            @endif
                                        </span>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                        <div></div>
                        <div class="mt-2 flex text-[11px] text-ink-2" aria-hidden="true">
                            @foreach ($series as $index => $day)
                                <span class="min-w-0 flex-1 overflow-visible whitespace-nowrap">{{ $index % $labelEvery === 0 ? $day['label'] : '' }}</span>
                            @endforeach
                        </div>
                    </div>

                    @if ($summary['views'] === 0)
                        <p class="mt-4 rounded-xl bg-surface-2 px-4 py-3 text-sm text-ink-2">No views in this period yet. Share your projects and profile — new visits appear here the same day.</p>
                    @endif

                    <details class="mt-5 rounded-xl border border-line">
                        <summary class="cursor-pointer px-4 py-2.5 text-sm font-semibold text-ink">Show as table</summary>
                        <div class="max-h-72 overflow-auto border-t border-line">
                            <table class="w-full text-left text-sm">
                                <thead class="sticky top-0 bg-surface-2 text-xs text-ink-2">
                                    <tr>
                                        <th scope="col" class="px-4 py-2 font-semibold">Day</th>
                                        <th scope="col" class="px-4 py-2 font-semibold">Project views</th>
                                        <th scope="col" class="px-4 py-2 font-semibold">Profile visits</th>
                                        <th scope="col" class="px-4 py-2 font-semibold">New followers</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach (array_reverse($series) as $day)
                                        <tr>
                                            <td class="px-4 py-2">{{ $day['label'] }}</td>
                                            <td class="px-4 py-2 tabular-nums">{{ number_format($day['project_views']) }}</td>
                                            <td class="px-4 py-2 tabular-nums">{{ number_format($day['profile_views']) }}</td>
                                            <td class="px-4 py-2 tabular-nums">{{ number_format($day['followers']) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                </div>

                <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                    {{-- Top projects --}}
                    <div class="card p-5 sm:p-6">
                        <h3 class="font-semibold text-ink">Top projects</h3>
                        @if ($report['top_projects'] === [])
                            <p class="mt-3 text-sm text-ink-2">None of your projects were viewed in this period.</p>
                        @else
                            <div class="mt-3 overflow-x-auto">
                                <table class="w-full min-w-[420px] text-left text-sm">
                                    <thead class="text-xs text-ink-2">
                                        <tr class="border-b border-line">
                                            <th scope="col" class="py-2 pr-3 font-semibold">Project</th>
                                            <th scope="col" class="px-3 py-2 text-right font-semibold">Views</th>
                                            <th scope="col" class="px-3 py-2 text-right font-semibold">Visitors</th>
                                            <th scope="col" class="py-2 pl-3 text-right font-semibold">Saves</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-line">
                                        @foreach ($report['top_projects'] as $project)
                                            <tr>
                                                <td class="max-w-[260px] truncate py-2.5 pr-3"><a href="{{ $project['url'] }}" class="font-semibold text-ink hover:text-brand-700">{{ $project['title'] }}</a></td>
                                                <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format($project['views']) }}</td>
                                                <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format($project['visitors']) }}</td>
                                                <td class="py-2.5 pl-3 text-right tabular-nums">{{ number_format($project['saves']) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    {{-- Engagement --}}
                    <div class="card p-5 sm:p-6">
                        <h3 class="font-semibold text-ink">Engagement</h3>
                        <p class="mt-3 font-display text-4xl font-extrabold text-ink">{{ rtrim(rtrim(number_format($summary['engagement_rate'], 1), '0'), '.') }}%</p>
                        <p class="mt-1 text-sm text-ink-2">Saves and new follows per 100 project views.</p>
                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex justify-between"><dt class="text-ink-2">Project views</dt><dd class="font-semibold text-ink tabular-nums">{{ number_format($summary['project_views']) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-2">Saves</dt><dd class="font-semibold text-ink tabular-nums">{{ number_format($summary['saves']) }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-2">New followers</dt><dd class="font-semibold text-ink tabular-nums">{{ number_format($summary['new_followers']) }}</dd></div>
                        </dl>
                        <p class="mt-4 text-xs text-ink-2">Video watch time will appear here once video uploads arrive.</p>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
