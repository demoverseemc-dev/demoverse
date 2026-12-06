<?php

namespace App\Services;

use App\Models\ActivityEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Records real user actions for profile "Activity" tabs and dashboard feeds.
 * Never use this to fabricate activity.
 */
class ActivityLogger
{
    /**
     * @param  array{title?: string, url?: string, thumbnail?: string|null}  $data
     */
    public function log(User $user, string $type, ?Model $subject = null, array $data = []): ActivityEvent
    {
        return ActivityEvent::create([
            'user_id' => $user->id,
            'type' => $type,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'data' => $data,
            'is_public' => (bool) $user->settings->show_activity,
            'created_at' => now(),
        ]);
    }
}
