<?php

namespace App\Http\Controllers;

use App\Enums\CollaborationRequestStatus;
use App\Enums\CollaborationStatus;
use App\Http\Requests\Projects\StoreCollaborationRequestRequest;
use App\Models\CollaborationRequest;
use App\Models\Project;
use App\Notifications\CollaborationAccepted;
use App\Notifications\CollaborationDeclined;
use App\Notifications\CollaborationRequested;
use App\Services\ActivityLogger;
use App\Support\Respond;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CollaborationRequestController extends Controller
{
    /**
     * Ask to join a project. A withdrawn request may be re-opened; any other existing request is a duplicate.
     */
    public function store(StoreCollaborationRequestRequest $request, Project $project): JsonResponse|RedirectResponse
    {
        abort_unless(Gate::allows('view', $project), 404);

        $user = $request->user();

        if ($project->hasMember($user)) {
            return Respond::failure($request, "You're already on this team.");
        }

        $existing = CollaborationRequest::query()
            ->where('project_id', $project->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing !== null && $existing->status !== CollaborationRequestStatus::Withdrawn) {
            return Respond::failure($request, "You've already requested to join this project.");
        }

        if (! $project->isAcceptingRequests()) {
            return Respond::failure($request, $project->hasOpenSlots()
                ? "This project isn't accepting collaborators right now."
                : 'This team is full.');
        }

        $this->authorize('requestToJoin', $project);

        $collaborationRequest = $existing ?? new CollaborationRequest(['project_id' => $project->id, 'user_id' => $user->id]);
        $collaborationRequest->fill([
            'desired_role' => $request->string('desired_role')->squish()->toString(),
            'message' => $request->filled('message') ? trim((string) $request->input('message')) : null,
            'status' => CollaborationRequestStatus::Pending,
            'responded_at' => null,
        ])->save();

        $collaborationRequest->setRelation('project', $project)->setRelation('user', $user);
        $project->owner->notify(new CollaborationRequested($collaborationRequest));

        return Respond::success($request, 'Request sent to '.$project->owner->name, route('projects.show', $project));
    }

    /**
     * Accept or decline a pending request (project owner only).
     */
    public function update(Request $request, CollaborationRequest $collaborationRequest, ActivityLogger $activity): JsonResponse|RedirectResponse
    {
        $project = $collaborationRequest->project;

        $this->authorize('manage', $project);

        $validated = $request->validate([
            'status' => ['required', Rule::in([CollaborationRequestStatus::Accepted->value, CollaborationRequestStatus::Rejected->value])],
        ]);

        if (! $collaborationRequest->isPending()) {
            return Respond::failure($request, 'This request has already been answered.');
        }

        $requester = $collaborationRequest->user;

        if ($validated['status'] === CollaborationRequestStatus::Rejected->value) {
            $collaborationRequest->update(['status' => CollaborationRequestStatus::Rejected, 'responded_at' => now()]);
            $requester->notify(new CollaborationDeclined($collaborationRequest));

            return Respond::success($request, 'Request declined', null, $this->counts($project));
        }

        $accepted = DB::transaction(function () use ($project, $collaborationRequest, $requester) {
            $project->unsetRelation('members');
            unset($project->members_count);

            if (! $project->hasOpenSlots()) {
                return false;
            }

            $project->members()->syncWithoutDetaching([
                $requester->id => [
                    'role' => 'member',
                    'title' => Str::limit((string) $collaborationRequest->desired_role, 60, '') ?: null,
                    'can_edit' => false,
                    'joined_at' => now(),
                ],
            ]);

            $collaborationRequest->update(['status' => CollaborationRequestStatus::Accepted, 'responded_at' => now()]);

            if (! $project->hasOpenSlots()) {
                $project->update(['collaboration_status' => CollaborationStatus::Closed]);
            }

            return true;
        });

        if (! $accepted) {
            return Respond::failure($request, 'Your team is full. Increase the team size or remove a member first.');
        }

        $requester->notify(new CollaborationAccepted($collaborationRequest));
        $activity->log($requester, 'project.joined', $project, [
            'title' => $project->title,
            'url' => route('projects.show', $project),
            'thumbnail' => $project->coverUrl(),
        ]);

        return Respond::success($request, $requester->name.' joined the team', route('projects.manage', $project), $this->counts($project));
    }

    /**
     * Withdraw your own pending request.
     */
    public function destroy(Request $request, CollaborationRequest $collaborationRequest): JsonResponse|RedirectResponse
    {
        abort_unless($collaborationRequest->user_id === $request->user()->id, 403);

        if (! $collaborationRequest->isPending()) {
            return Respond::failure($request, 'Only pending requests can be withdrawn.');
        }

        $collaborationRequest->update(['status' => CollaborationRequestStatus::Withdrawn, 'responded_at' => null]);

        return Respond::success($request, 'Request withdrawn', null, [
            'status' => CollaborationRequestStatus::Withdrawn->value,
            'status_label' => CollaborationRequestStatus::Withdrawn->label(),
        ]);
    }

    /**
     * Live numbers for the manage page.
     *
     * @return array<string, int|string>
     */
    private function counts(Project $project): array
    {
        return [
            'pending_count' => $project->pendingRequestCount(),
            'team_size' => $project->members()->count(),
            'max_team_size' => $project->max_team_size,
        ];
    }
}
