<?php

namespace App\Policies;

use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    /**
     * Published public/unlisted projects are visible to everyone.
     * Drafts and private projects are visible to the team only.
     */
    public function view(?User $user, Project $project): bool
    {
        if ($project->isPublished() && $project->visibility !== ProjectVisibility::Private) {
            return true;
        }

        return $project->hasMember($user);
    }

    public function create(User $user): bool
    {
        return $user->hasVerifiedEmail();
    }

    /**
     * Owner, or collaborators the owner granted edit rights.
     */
    public function update(User $user, Project $project): bool
    {
        return $project->canBeEditedBy($user);
    }

    /**
     * Only the owner can delete, publish, manage the team and answer requests.
     */
    public function delete(User $user, Project $project): bool
    {
        return $project->isOwnedBy($user);
    }

    public function manage(User $user, Project $project): bool
    {
        return $project->isOwnedBy($user);
    }

    /**
     * Whether the user may send a collaboration request.
     */
    public function requestToJoin(User $user, Project $project): bool
    {
        return $user->hasVerifiedEmail()
            && ! $project->hasMember($user)
            && $project->isAcceptingRequests()
            && $this->view($user, $project);
    }
}
