<?php

namespace App\Services;

use App\Models\PageView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Records real project and profile views for analytics.
 *
 * Owners viewing their own pages, link prefetches and obvious bots are not counted. Visitors are identified
 * by a keyed hash of their account id or session id (never their IP), one row per visitor, subject and day.
 * A tracking failure is logged and never breaks the page.
 */
class ViewTracker
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|facebookexternalhit|headless|lighthouse|monitor/i';

    public function record(string $subjectType, int $subjectId, int $ownerId, Request $request): void
    {
        $viewer = $request->user();

        if ($viewer?->id === $ownerId || ! $this->isCountable($request)) {
            return;
        }

        $identity = $viewer ? 'user:'.$viewer->id : 'session:'.($request->hasSession() ? $request->session()->getId() : $request->ip());
        $hash = hash_hmac('sha256', $identity, (string) config('app.key'));
        $now = now();

        try {
            DB::table('page_views')->upsert(
                [[
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'owner_id' => $ownerId,
                    'viewer_id' => $viewer?->id,
                    'visitor_hash' => $hash,
                    'viewed_on' => $now->toDateString(),
                    'hits' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]],
                ['subject_type', 'subject_id', 'visitor_hash', 'viewed_on'],
                ['hits' => DB::raw('page_views.hits + 1'), 'updated_at' => $now],
            );
        } catch (Throwable $exception) {
            Log::warning('View tracking failed', ['subject' => $subjectType.':'.$subjectId, 'error' => $exception->getMessage()]);
        }
    }

    public function recordProject(int $projectId, int $ownerId, Request $request): void
    {
        $this->record(PageView::SUBJECT_PROJECT, $projectId, $ownerId, $request);
    }

    public function recordProfile(int $userId, Request $request): void
    {
        $this->record(PageView::SUBJECT_PROFILE, $userId, $userId, $request);
    }

    private function isCountable(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson()) {
            return false;
        }

        $purpose = strtolower((string) ($request->header('Sec-Purpose') ?? $request->header('Purpose') ?? ''));

        if (str_contains($purpose, 'prefetch')) {
            return false;
        }

        $agent = (string) $request->userAgent();

        return $agent !== '' && preg_match(self::BOT_PATTERN, $agent) !== 1;
    }
}
