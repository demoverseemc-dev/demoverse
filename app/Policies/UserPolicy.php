<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Public profiles are visible to everyone; private profiles only to their owner.
     */
    public function view(?User $viewer, User $user): bool
    {
        if ($viewer !== null && $viewer->is($user)) {
            return true;
        }

        return $user->hasVerifiedEmail() && $user->profile->is_public;
    }

    /**
     * Users cannot follow themselves.
     */
    public function follow(User $viewer, User $user): bool
    {
        return $viewer->hasVerifiedEmail() && ! $viewer->is($user) && $this->view($viewer, $user);
    }

    /**
     * Whether the viewer may start a conversation with the user.
     */
    public function message(User $viewer, User $user): bool
    {
        if ($viewer->is($user) || ! $viewer->hasVerifiedEmail()) {
            return false;
        }

        if ($user->settings->allow_messages_from_anyone) {
            return true;
        }

        // Otherwise only people the recipient follows may message them.
        return $user->isFollowing($viewer);
    }
}
