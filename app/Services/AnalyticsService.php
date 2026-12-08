<?php

namespace App\Services;

use App\Models\PageView;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Creator analytics built only from recorded data: page_views (ViewTracker), saved_projects and follows.
 * Nothing is estimated or invented; days without activity show as zero.
 */
class AnalyticsService
{
    /** Ranges offered to Premium members, in days. */
    public const RANGES = [7, 30, 90];

    /**
     * All-time totals (shown on every plan).
     *
     * @return array{project_views: int, profile_views: int, saves: int, followers: int, projects: int}
     */
    public function totals(User $user): array
    {
        return [
            'project_views' => (int) PageView::query()->where('owner_id', $user->id)->where('subject_type', PageView::SUBJECT_PROJECT)->sum('hits'),
            'profile_views' => (int) PageView::query()->where('owner_id', $user->id)->where('subject_type', PageView::SUBJECT_PROFILE)->sum('hits'),
            'saves' => (int) DB::table('saved_projects')->join('projects', 'projects.id', '=', 'saved_projects.project_id')->where('projects.user_id', $user->id)->count(),
            'followers' => (int) DB::table('follows')->where('following_id', $user->id)->count(),
            'projects' => (int) $user->projects()->count(),
        ];
    }

    /**
     * Advanced analytics for one range (Premium).
     *
     * @return array<string, mixed>
     */
    public function report(User $user, int $days): array
    {
        $days = in_array($days, self::RANGES, true) ? $days : 30;
        $end = CarbonImmutable::today();
        $start = $end->subDays($days - 1);
        $previousStart = $start->subDays($days);
        $previousEnd = $start->subDay();

        $current = $this->periodSummary($user, $start, $end);
        $previous = $this->periodSummary($user, $previousStart, $previousEnd);

        return [
            'days' => $days,
            'start' => $start,
            'end' => $end,
            'summary' => $current,
            'change' => collect($current)->map(fn (int|float $value, string $key) => $this->change($value, $previous[$key] ?? 0))->all(),
            'series' => $this->dailySeries($user, $start, $end),
            'top_projects' => $this->topProjects($user, $start, $end),
        ];
    }

    /**
     * @return array{views: int, project_views: int, profile_views: int, visitors: int, saves: int, new_followers: int, engagement_rate: float}
     */
    private function periodSummary(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $views = PageView::query()
            ->where('owner_id', $user->id)
            ->whereBetween('viewed_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('subject_type, sum(hits) as hits')
            ->groupBy('subject_type')
            ->pluck('hits', 'subject_type');

        $projectViews = (int) ($views[PageView::SUBJECT_PROJECT] ?? 0);
        $profileViews = (int) ($views[PageView::SUBJECT_PROFILE] ?? 0);

        $visitors = (int) PageView::query()
            ->where('owner_id', $user->id)
            ->whereBetween('viewed_on', [$start->toDateString(), $end->toDateString()])
            ->distinct()
            ->count('visitor_hash');

        $saves = (int) DB::table('saved_projects')
            ->join('projects', 'projects.id', '=', 'saved_projects.project_id')
            ->where('projects.user_id', $user->id)
            ->whereBetween('saved_projects.created_at', [$start->startOfDay(), $end->endOfDay()])
            ->count();

        $newFollowers = (int) DB::table('follows')
            ->where('following_id', $user->id)
            ->whereBetween('created_at', [$start->startOfDay(), $end->endOfDay()])
            ->count();

        return [
            'views' => $projectViews + $profileViews,
            'project_views' => $projectViews,
            'profile_views' => $profileViews,
            'visitors' => $visitors,
            'saves' => $saves,
            'new_followers' => $newFollowers,
            // Saves + follows earned per 100 project views in the period.
            'engagement_rate' => $projectViews > 0 ? round(($saves + $newFollowers) / $projectViews * 100, 1) : 0.0,
        ];
    }

    /**
     * One row per day: project views, profile views and new followers.
     *
     * @return array<int, array{date: string, label: string, project_views: int, profile_views: int, followers: int}>
     */
    private function dailySeries(User $user, CarbonImmutable $start, CarbonImmutable $end): array
    {
        $views = PageView::query()
            ->where('owner_id', $user->id)
            ->whereBetween('viewed_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('viewed_on, subject_type, sum(hits) as hits')
            ->groupBy('viewed_on', 'subject_type')
            ->get()
            ->groupBy(fn ($row) => substr((string) $row->getRawOriginal('viewed_on'), 0, 10));

        $follows = DB::table('follows')
            ->where('following_id', $user->id)
            ->whereBetween('created_at', [$start->startOfDay(), $end->endOfDay()])
            ->pluck('created_at')
            ->countBy(fn ($created) => substr((string) $created, 0, 10));

        $series = [];

        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $key = $day->toDateString();
            $rows = $views->get($key, collect());

            $series[] = [
                'date' => $key,
                'label' => $day->format('M j'),
                'project_views' => (int) $rows->where('subject_type', PageView::SUBJECT_PROJECT)->sum('hits'),
                'profile_views' => (int) $rows->where('subject_type', PageView::SUBJECT_PROFILE)->sum('hits'),
                'followers' => (int) ($follows[$key] ?? 0),
            ];
        }

        return $series;
    }

    /**
     * The owner's projects with the most views in the period.
     *
     * @return array<int, array{id: int, title: string, url: string, views: int, visitors: int, saves: int}>
     */
    private function topProjects(User $user, CarbonImmutable $start, CarbonImmutable $end, int $limit = 5): array
    {
        $rows = PageView::query()
            ->where('owner_id', $user->id)
            ->where('subject_type', PageView::SUBJECT_PROJECT)
            ->whereBetween('viewed_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('subject_id, sum(hits) as views, count(distinct visitor_hash) as visitors')
            ->groupBy('subject_id')
            ->orderByDesc('views')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return [];
        }

        $projects = $user->projects()->whereIn('id', $rows->pluck('subject_id'))->get()->keyBy('id');
        $saves = DB::table('saved_projects')
            ->whereIn('project_id', $rows->pluck('subject_id'))
            ->whereBetween('created_at', [$start->startOfDay(), $end->endOfDay()])
            ->selectRaw('project_id, count(*) as saves')
            ->groupBy('project_id')
            ->pluck('saves', 'project_id');

        return $rows
            ->filter(fn ($row) => $projects->has($row->subject_id))
            ->map(fn ($row) => [
                'id' => (int) $row->subject_id,
                'title' => $projects[$row->subject_id]->title,
                'url' => route('projects.show', $projects[$row->subject_id]),
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
                'saves' => (int) ($saves[$row->subject_id] ?? 0),
            ])
            ->values()
            ->all();
    }

    /**
     * Percent change from the previous period, or null when there is nothing to compare with.
     */
    private function change(int|float $current, int|float $previous): ?float
    {
        if ($previous == 0) {
            return null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }
}
