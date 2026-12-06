<?php

namespace App\Policies;

use App\Enums\CommissionRequestStatus;
use App\Models\CommissionRequest;
use App\Models\User;

class CommissionRequestPolicy
{
    /**
     * Only the client and the artist can see a commission request.
     */
    public function view(User $user, CommissionRequest $request): bool
    {
        return $request->involves($user);
    }

    /**
     * Status changes are further restricted by CommissionRequest::TRANSITIONS.
     */
    public function update(User $user, CommissionRequest $request): bool
    {
        return $request->involves($user) && $request->allowedTransitionsFor($user) !== [];
    }

    /**
     * Only the client can leave private experience feedback, once the work is completed.
     */
    public function leaveFeedback(User $user, CommissionRequest $request): bool
    {
        return $request->client_id === $user->id
            && $request->status === CommissionRequestStatus::Completed
            && $request->client_rating === null;
    }
}
