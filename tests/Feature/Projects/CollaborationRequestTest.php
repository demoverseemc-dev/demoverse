<?php

namespace Tests\Feature\Projects;

use App\Enums\CollaborationRequestStatus;
use App\Enums\CollaborationStatus;
use App\Models\ActivityEvent;
use App\Models\CollaborationRequest;
use App\Models\Project;
use App\Models\User;
use App\Notifications\CollaborationAccepted;
use App\Notifications\CollaborationDeclined;
use App\Notifications\CollaborationRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CollaborationRequestTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    private function pendingRequest(Project $project, ?User $user = null, string $status = 'pending'): CollaborationRequest
    {
        return CollaborationRequest::create([
            'project_id' => $project->id,
            'user_id' => ($user ?? User::factory()->create())->id,
            'desired_role' => 'Background Painter',
            'message' => 'I would love to help.',
            'status' => $status,
        ]);
    }

    public function test_a_user_can_request_to_join_an_open_project(): void
    {
        $project = Project::factory()->published()->create();
        $artist = User::factory()->create();

        $this->actingAs($artist)
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => '  2D   Animator ', 'message' => 'Portfolio linked.'])
            ->assertOk()
            ->assertExactJson([
                'message' => 'Request sent to '.$project->owner->name,
                'redirect' => route('projects.show', $project),
            ]);

        $request = CollaborationRequest::sole();
        $this->assertSame($artist->id, $request->user_id);
        $this->assertSame('2D Animator', $request->desired_role);
        $this->assertSame('Portfolio linked.', $request->message);
        $this->assertSame(CollaborationRequestStatus::Pending, $request->status);

        Notification::assertSentTo($project->owner, CollaborationRequested::class, fn (CollaborationRequested $notification) => $notification->request->is($request));
    }

    public function test_classic_form_requests_redirect_with_a_flash_message(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('success', 'Request sent to '.$project->owner->name);
    }

    public function test_a_desired_role_is_required(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs(User::factory()->create())
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => '', 'message' => str_repeat('a', 1001)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['desired_role', 'message']);

        $this->assertSame(0, CollaborationRequest::count());
        Notification::assertNothingSent();
    }

    public function test_duplicate_pending_or_answered_requests_are_rejected(): void
    {
        $project = Project::factory()->published()->create();
        $pendingUser = User::factory()->create();
        $rejectedUser = User::factory()->create();
        $this->pendingRequest($project, $pendingUser);
        $this->pendingRequest($project, $rejectedUser, 'rejected');

        foreach ([$pendingUser, $rejectedUser] as $user) {
            $this->actingAs($user)
                ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
                ->assertUnprocessable()
                ->assertExactJson(['message' => "You've already requested to join this project."]);
        }

        $this->assertSame(2, CollaborationRequest::count());
        Notification::assertNothingSent();
    }

    public function test_a_withdrawn_request_is_reopened_as_pending(): void
    {
        $project = Project::factory()->published()->create();
        $artist = User::factory()->create();
        $withdrawn = $this->pendingRequest($project, $artist, 'withdrawn');

        $this->actingAs($artist)
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Compositor'])
            ->assertOk();

        $request = CollaborationRequest::sole();
        $this->assertSame($withdrawn->id, $request->id);
        $this->assertSame(CollaborationRequestStatus::Pending, $request->status);
        $this->assertSame('Compositor', $request->desired_role);
        $this->assertNull($request->message);
        Notification::assertSentTo($project->owner, CollaborationRequested::class);
    }

    public function test_requests_to_a_full_team_are_rejected(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 2]);
        $this->addMember($project);

        $this->actingAs(User::factory()->create())
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'This team is full.']);

        $this->assertSame(0, CollaborationRequest::count());
    }

    public function test_requests_to_a_project_closed_to_collaborators_are_rejected(): void
    {
        $project = Project::factory()->published()->create(['collaboration_status' => 'closed']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => "This project isn't accepting collaborators right now."]);

        $this->assertSame(0, CollaborationRequest::count());
    }

    public function test_team_members_cannot_request_to_join_their_own_project(): void
    {
        $project = Project::factory()->published()->create();
        $member = $this->addMember($project);

        foreach ([$project->owner, $member] as $user) {
            $this->actingAs($user)
                ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
                ->assertUnprocessable()
                ->assertExactJson(['message' => "You're already on this team."]);
        }

        $this->assertSame(0, CollaborationRequest::count());
    }

    public function test_drafts_and_private_projects_cannot_be_requested_by_strangers(): void
    {
        $draft = Project::factory()->create();
        $private = Project::factory()->published()->private()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->postJson(route('collaboration-requests.store', $draft), ['desired_role' => 'Animator'])->assertNotFound();
        $this->actingAs($stranger)->postJson(route('collaboration-requests.store', $private), ['desired_role' => 'Animator'])->assertNotFound();

        $this->assertSame(0, CollaborationRequest::count());
    }

    public function test_guests_and_unverified_users_cannot_request_to_join(): void
    {
        $project = Project::factory()->published()->create();

        $this->post(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])->assertRedirect(route('login'));

        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, CollaborationRequest::count());
    }

    public function test_owner_accepts_a_request_and_the_requester_joins_the_team(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 4]);
        $request = $this->pendingRequest($project);

        $this->actingAs($project->owner)
            ->patchJson(route('collaboration-requests.update', $request), ['status' => 'accepted'])
            ->assertOk()
            ->assertExactJson([
                'message' => $request->user->name.' joined the team',
                'redirect' => route('projects.manage', $project),
                'pending_count' => 0,
                'team_size' => 2,
                'max_team_size' => 4,
            ]);

        $request->refresh();
        $this->assertSame(CollaborationRequestStatus::Accepted, $request->status);
        $this->assertNotNull($request->responded_at);

        $member = $project->members()->whereKey($request->user_id)->sole();
        $this->assertSame('member', $member->pivot->role);
        $this->assertSame('Background Painter', $member->pivot->title);
        $this->assertFalse((bool) $member->pivot->can_edit);
        $this->assertNotNull($member->pivot->joined_at);

        $this->assertSame(CollaborationStatus::Open, $project->fresh()->collaboration_status);
        $this->assertSame(1, ActivityEvent::where('type', 'project.joined')->where('user_id', $request->user_id)->count());

        Notification::assertSentTo($request->user, CollaborationAccepted::class, fn (CollaborationAccepted $notification) => $notification->request->is($request));
        Notification::assertNotSentTo($request->user, CollaborationDeclined::class);
    }

    public function test_filling_the_last_slot_closes_collaboration(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 2]);
        $request = $this->pendingRequest($project);

        $this->actingAs($project->owner)
            ->patchJson(route('collaboration-requests.update', $request), ['status' => 'accepted'])
            ->assertOk()
            ->assertJson(['team_size' => 2, 'max_team_size' => 2]);

        $this->assertSame(CollaborationStatus::Closed, $project->fresh()->collaboration_status);
        $this->assertFalse($project->fresh()->isAcceptingRequests());
    }

    public function test_accepting_when_the_team_is_already_full_fails_without_changes(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 3]);
        $request = $this->pendingRequest($project);
        $this->addMember($project);
        $this->addMember($project);

        $this->actingAs($project->owner)
            ->patchJson(route('collaboration-requests.update', $request), ['status' => 'accepted'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'Your team is full. Increase the team size or remove a member first.']);

        $this->assertTrue($request->fresh()->isPending());
        $this->assertFalse($project->hasMember($request->user));
        Notification::assertNothingSent();
    }

    public function test_owner_declines_a_request(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project);

        $this->actingAs($project->owner)
            ->patchJson(route('collaboration-requests.update', $request), ['status' => 'rejected'])
            ->assertOk()
            ->assertExactJson([
                'message' => 'Request declined',
                'redirect' => null,
                'pending_count' => 0,
                'team_size' => 1,
                'max_team_size' => 4,
            ]);

        $request->refresh();
        $this->assertSame(CollaborationRequestStatus::Rejected, $request->status);
        $this->assertNotNull($request->responded_at);
        $this->assertFalse($project->hasMember($request->user));

        Notification::assertSentTo($request->user, CollaborationDeclined::class, fn (CollaborationDeclined $notification) => $notification->request->is($request));
        Notification::assertNotSentTo($request->user, CollaborationAccepted::class);
    }

    public function test_only_the_owner_can_answer_requests(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project);
        $editor = $this->addMember($project, canEdit: true);

        foreach ([$editor, $request->user, User::factory()->create()] as $user) {
            $this->actingAs($user)
                ->patchJson(route('collaboration-requests.update', $request), ['status' => 'accepted'])
                ->assertForbidden();
        }

        $this->assertTrue($request->fresh()->isPending());
        $this->assertFalse($project->hasMember($request->user));
        Notification::assertNothingSent();
    }

    public function test_only_pending_requests_can_be_answered(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project, status: 'withdrawn');

        $this->actingAs($project->owner)
            ->patchJson(route('collaboration-requests.update', $request), ['status' => 'accepted'])
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'This request has already been answered.']);

        $this->assertSame(CollaborationRequestStatus::Withdrawn, $request->fresh()->status);
        $this->assertFalse($project->hasMember($request->user));
        Notification::assertNothingSent();
    }

    public function test_answer_status_must_be_accepted_or_rejected(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project);

        $this->actingAs($project->owner)
            ->patchJson(route('collaboration-requests.update', $request), ['status' => 'withdrawn'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertTrue($request->fresh()->isPending());
    }

    public function test_requester_can_withdraw_a_pending_request(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project);

        $this->actingAs($request->user)
            ->deleteJson(route('collaboration-requests.destroy', $request))
            ->assertOk()
            ->assertExactJson([
                'message' => 'Request withdrawn',
                'redirect' => null,
                'status' => 'withdrawn',
                'status_label' => 'Withdrawn',
            ]);

        $this->assertSame(CollaborationRequestStatus::Withdrawn, $request->fresh()->status);
    }

    public function test_only_the_requester_can_withdraw(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project);

        $this->actingAs($project->owner)->deleteJson(route('collaboration-requests.destroy', $request))->assertForbidden();
        $this->actingAs(User::factory()->create())->deleteJson(route('collaboration-requests.destroy', $request))->assertForbidden();

        $this->assertTrue($request->fresh()->isPending());
    }

    public function test_answered_requests_cannot_be_withdrawn(): void
    {
        $project = Project::factory()->published()->create();
        $request = $this->pendingRequest($project, status: 'accepted');

        $this->actingAs($request->user)
            ->deleteJson(route('collaboration-requests.destroy', $request))
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'Only pending requests can be withdrawn.']);

        $this->assertSame(CollaborationRequestStatus::Accepted, $request->fresh()->status);
    }
}
