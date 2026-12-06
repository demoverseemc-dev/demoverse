<?php

namespace Tests\Feature\Projects;

use App\Enums\CollaborationRequestStatus;
use App\Models\CollaborationRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamMemberTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    private function acceptedRequest(Project $project, User $user): CollaborationRequest
    {
        return CollaborationRequest::create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'desired_role' => 'Animator',
            'status' => 'accepted',
        ]);
    }

    public function test_owner_can_grant_and_revoke_edit_rights(): void
    {
        $project = Project::factory()->published()->create();
        $member = $this->addMember($project);

        $this->actingAs($project->owner)
            ->patchJson(route('projects.members.update', [$project, $member]), ['can_edit' => true])
            ->assertOk()
            ->assertExactJson([
                'message' => $member->name.' can now edit the project',
                'redirect' => null,
                'can_edit' => true,
                'title' => null,
            ]);

        $this->assertTrue($project->canBeEditedBy($member));
        $this->actingAs($member)->get(route('projects.edit', $project))->assertOk();

        $this->actingAs($project->owner)
            ->patchJson(route('projects.members.update', [$project, $member]), ['can_edit' => false])
            ->assertOk()
            ->assertJson(['message' => $member->name.' can no longer edit the project', 'can_edit' => false]);

        $this->assertFalse($project->canBeEditedBy($member));
        $this->actingAs($member)->get(route('projects.edit', $project))->assertForbidden();
    }

    public function test_owner_can_set_a_member_title(): void
    {
        $project = Project::factory()->published()->create();
        $member = $this->addMember($project, canEdit: true);

        $this->actingAs($project->owner)
            ->patchJson(route('projects.members.update', [$project, $member]), ['title' => '  Lead Animator '])
            ->assertOk()
            ->assertExactJson(['message' => 'Member updated', 'redirect' => null, 'can_edit' => true, 'title' => 'Lead Animator']);

        $this->assertSame('Lead Animator', $project->members()->whereKey($member->id)->sole()->pivot->title);

        $this->actingAs($project->owner)
            ->patchJson(route('projects.members.update', [$project, $member]), ['title' => str_repeat('a', 61)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title']);
    }

    public function test_the_owners_own_access_cannot_be_changed(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs($project->owner)
            ->patchJson(route('projects.members.update', [$project, $project->owner]), ['can_edit' => false])
            ->assertUnprocessable()
            ->assertExactJson(['message' => "The owner's access can't be changed."]);

        $this->assertTrue((bool) $project->members()->whereKey($project->user_id)->sole()->pivot->can_edit);
    }

    public function test_only_the_owner_can_change_member_access(): void
    {
        $project = Project::factory()->published()->create();
        $editor = $this->addMember($project, canEdit: true);
        $member = $this->addMember($project);

        $this->actingAs($editor)
            ->patchJson(route('projects.members.update', [$project, $member]), ['can_edit' => true])
            ->assertForbidden();

        $this->actingAs($member)
            ->patchJson(route('projects.members.update', [$project, $member]), ['can_edit' => true])
            ->assertForbidden();

        $this->assertFalse($project->canBeEditedBy($member));
    }

    public function test_updating_someone_outside_the_team_returns_404(): void
    {
        $project = Project::factory()->published()->create();
        $outsider = User::factory()->create();

        $this->actingAs($project->owner)
            ->patchJson(route('projects.members.update', [$project, $outsider]), ['can_edit' => true])
            ->assertNotFound();

        $this->assertFalse($project->hasMember($outsider));
    }

    public function test_owner_can_remove_a_member_who_then_cannot_request_again(): void
    {
        $project = Project::factory()->published()->create();
        $member = $this->addMember($project);
        $request = $this->acceptedRequest($project, $member);

        $this->actingAs($project->owner)
            ->deleteJson(route('projects.members.destroy', [$project, $member]))
            ->assertOk()
            ->assertExactJson([
                'message' => $member->name.' was removed from the team',
                'redirect' => null,
                'team_size' => 1,
            ]);

        $this->assertFalse($project->hasMember($member));
        $this->assertSame(CollaborationRequestStatus::Rejected, $request->fresh()->status);

        $this->actingAs($member)
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
            ->assertUnprocessable();
    }

    public function test_a_member_can_leave_a_public_project_and_request_again_later(): void
    {
        $project = Project::factory()->published()->create();
        $member = $this->addMember($project);
        $request = $this->acceptedRequest($project, $member);

        $this->actingAs($member)
            ->delete(route('projects.members.destroy', [$project, $member]))
            ->assertRedirect(route('projects.show', $project))
            ->assertSessionHas('success', 'You left '.$project->title);

        $this->assertFalse($project->hasMember($member));
        $this->assertSame(CollaborationRequestStatus::Withdrawn, $request->fresh()->status);

        $this->actingAs($member)
            ->postJson(route('collaboration-requests.store', $project), ['desired_role' => 'Animator'])
            ->assertOk();
    }

    public function test_leaving_a_private_project_redirects_to_my_projects(): void
    {
        $project = Project::factory()->published()->private()->create();
        $member = $this->addMember($project);

        $this->actingAs($member)
            ->deleteJson(route('projects.members.destroy', [$project, $member]))
            ->assertOk()
            ->assertJson(['redirect' => route('projects.mine')]);

        $this->assertFalse($project->hasMember($member));
    }

    public function test_the_owner_cannot_be_removed_or_leave(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs($project->owner)
            ->deleteJson(route('projects.members.destroy', [$project, $project->owner]))
            ->assertUnprocessable()
            ->assertExactJson(['message' => "Owners can't leave their own project. Delete it instead."]);

        $this->assertTrue($project->members()->whereKey($project->user_id)->exists());
    }

    public function test_members_cannot_remove_other_members_or_the_owner(): void
    {
        $project = Project::factory()->published()->create();
        $editor = $this->addMember($project, canEdit: true);
        $member = $this->addMember($project);

        $this->actingAs($editor)->deleteJson(route('projects.members.destroy', [$project, $member]))->assertForbidden();
        $this->actingAs($editor)->deleteJson(route('projects.members.destroy', [$project, $project->owner]))->assertForbidden();
        $this->actingAs(User::factory()->create())->deleteJson(route('projects.members.destroy', [$project, $member]))->assertForbidden();

        $this->assertTrue($project->hasMember($member));
        $this->assertTrue($project->members()->whereKey($project->user_id)->exists());
    }

    public function test_removing_someone_outside_the_team_returns_404(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs($project->owner)
            ->deleteJson(route('projects.members.destroy', [$project, User::factory()->create()]))
            ->assertNotFound();
    }
}
