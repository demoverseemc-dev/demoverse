<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationRequestStatus;
use App\Models\CollaborationRequest;
use App\Models\Project;
use App\Models\User;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProjectMemberController extends Controller
{
    /**
     * Owner changes a member's edit rights or title.
     */
    public function update(Request $request, Project $project, User $member): JsonResponse|RedirectResponse
    {
        $this->authorize('manage', $project);

        $pivot = $this->membership($project, $member);

        $validated = $request->validate([
            'can_edit' => ['sometimes', 'boolean'],
            'title' => ['sometimes', 'nullable', 'string', 'max:60'],
        ]);

        if ($pivot->role === 'owner' && array_key_exists('can_edit', $validated)) {
            return Respond::failure($request, "The owner's access can't be changed.");
        }

        $changes = [];
        if (array_key_exists('can_edit', $validated)) {
            $changes['can_edit'] = (bool) $validated['can_edit'];
        }
        if (array_key_exists('title', $validated)) {
            $changes['title'] = filled($validated['title']) ? trim($validated['title']) : null;
        }

        if ($changes !== []) {
            $project->members()->updateExistingPivot($member->id, $changes);
        }

        $message = match (true) {
            array_key_exists('can_edit', $changes) && $changes['can_edit'] => $member->name.' can now edit the project',
            array_key_exists('can_edit', $changes) => $member->name.' can no longer edit the project',
            default => 'Member updated',
        };

        return Respond::success($request, $message, null, [
            'can_edit' => (bool) ($changes['can_edit'] ?? $pivot->can_edit),
            'title' => array_key_exists('title', $changes) ? $changes['title'] : $pivot->title,
        ]);
    }

    /**
     * Owner removes a member, or a member leaves. The owner can never be removed.
     */
    public function destroy(Request $request, Project $project, User $member): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $leaving = $user->is($member);

        abort_unless($leaving || $project->isOwnedBy($user), 403);

        $pivot = $this->membership($project, $member);

        if ($pivot->role === 'owner' || $project->isOwnedBy($member)) {
            return Respond::failure($request, $leaving
                ? "Owners can't leave their own project. Delete it instead."
                : "The project owner can't be removed.");
        }

        $project->members()->detach($member->id);

        // Someone who left may ask again later; someone removed by the owner may not.
        CollaborationRequest::query()
            ->where('project_id', $project->id)
            ->where('user_id', $member->id)
            ->where('status', CollaborationRequestStatus::Accepted)
            ->update(['status' => $leaving ? CollaborationRequestStatus::Withdrawn : CollaborationRequestStatus::Rejected]);

        if ($leaving) {
            $redirect = Gate::forUser($user)->allows('view', $project->fresh())
                ? route('projects.show', $project)
                : route('projects.mine');

            return Respond::success($request, 'You left '.$project->title, $redirect);
        }

        return Respond::success($request, $member->name.' was removed from the team', null, [
            'team_size' => $project->members()->count(),
        ]);
    }

    /**
     * The member's pivot row, or 404 when they are not on the team.
     */
    private function membership(Project $project, User $member): object
    {
        $row = $project->members()->whereKey($member->id)->first();

        abort_if($row === null, 404);

        return $row->pivot;
    }
}
