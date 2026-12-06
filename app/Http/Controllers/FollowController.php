<?php

namespace App\Http\Controllers;

use App\Models\ActivityEvent;
use App\Models\User;
use App\Notifications\NewFollower;
use App\Services\ActivityLogger;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FollowController extends Controller
{
    /**
     * Follow or unfollow an artist. Returns {following, followers_count, message} for AJAX callers.
     */
    public function toggle(Request $request, User $user, ActivityLogger $activity): JsonResponse|RedirectResponse
    {
        $this->authorize('follow', $user);

        $viewer = $request->user();

        $following = DB::transaction(function () use ($viewer, $user): bool {
            if ($viewer->following()->detach($user->id) > 0) {
                return false;
            }

            // insertOrIgnore keeps a double click / concurrent request from failing on the primary key.
            DB::table('follows')->insertOrIgnore([
                'follower_id' => $viewer->id,
                'following_id' => $user->id,
                'created_at' => now(),
            ]);

            return true;
        });

        if ($following) {
            $this->afterFollowing($viewer, $user, $activity);
        }

        return Respond::success(
            $request,
            $following ? "You're now following {$user->name}" : "You unfollowed {$user->name}",
            null,
            [
                'following' => $following,
                'followers_count' => $user->followers()->count(),
            ],
        );
    }

    /**
     * Notify the artist and record the activity — once per hour per follower, so
     * unfollowing and re-following does not spam the artist or the timeline.
     */
    protected function afterFollowing(User $viewer, User $user, ActivityLogger $activity): void
    {
        $since = now()->subHour();

        $recentlyNotified = $user->notifications()
            ->where('type', NewFollower::class)
            ->where('data->actor->username', $viewer->username)
            ->where('created_at', '>=', $since)
            ->exists();

        if (! $recentlyNotified) {
            $user->notify(new NewFollower($viewer));
        }

        $recentlyLogged = ActivityEvent::query()
            ->where('user_id', $viewer->id)
            ->where('type', 'user.followed')
            ->where('subject_type', $user->getMorphClass())
            ->where('subject_id', $user->id)
            ->where('created_at', '>=', $since)
            ->exists();

        if (! $recentlyLogged) {
            $activity->log($viewer, 'user.followed', $user, [
                'title' => $user->name,
                'url' => $user->profileUrl(),
                'thumbnail' => $user->avatarUrl(),
            ]);
        }
    }
}
