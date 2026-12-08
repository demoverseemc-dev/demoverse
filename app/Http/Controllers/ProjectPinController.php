<?php

namespace App\Http\Controllers;

use App\Exceptions\PlanLimitExceeded;
use App\Models\Project;
use App\Support\Entitlements;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ProjectPinController extends Controller
{
    /**
     * Pin or unpin one of your own published projects to the top of your profile.
     * The number of pins is limited by plan (config premium.plans.*.pinned_projects).
     */
    public function toggle(Request $request, Project $project): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($project->isOwnedBy($user), 404);

        if ($project->pinned_at !== null) {
            $project->forceFill(['pinned_at' => null])->save();

            return Respond::success($request, 'Project unpinned', extra: ['pinned' => false]);
        }

        if (! $project->isPublished()) {
            return Respond::failure($request, 'Publish this project before pinning it to your profile.');
        }

        $entitlements = Entitlements::for($user);
        $limit = (int) $entitlements->limit('pinned_projects');

        // Count and pin under a per-user lock so two quick taps cannot exceed the limit.
        Cache::lock('projects:pin:'.$user->id, 10)->block(5, function () use ($user, $project, $limit, $entitlements) {
            $pinned = $user->projects()->whereNotNull('pinned_at')->count();

            if ($pinned >= $limit) {
                $message = $entitlements->isPremium()
                    ? "You can pin up to {$limit} projects. Unpin one first."
                    : "Free accounts can pin {$limit} project. Unpin it first, or upgrade to Premium to pin up to "
                        .config('premium.plans.premium.pinned_projects').'.';

                throw new PlanLimitExceeded('pinned_projects', $message, 'project', $user);
            }

            $project->forceFill(['pinned_at' => now()])->save();
        });

        return Respond::success($request, 'Pinned to your profile', extra: ['pinned' => true]);
    }
}
