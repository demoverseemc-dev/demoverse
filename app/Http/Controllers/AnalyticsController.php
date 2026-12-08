<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use App\Support\Entitlements;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    /**
     * Creator analytics: all-time totals for everyone; daily trends, visitors, growth and top projects
     * for Premium members.
     */
    public function index(Request $request, AnalyticsService $analytics): View
    {
        $user = $request->user();
        $entitlements = Entitlements::for($user);
        $range = (int) $request->query('range', 30);

        return view('analytics.index', [
            'totals' => $analytics->totals($user),
            'advanced' => $entitlements->hasAdvancedAnalytics(),
            'report' => $entitlements->hasAdvancedAnalytics() ? $analytics->report($user, $range) : null,
            'ranges' => AnalyticsService::RANGES,
        ]);
    }
}
