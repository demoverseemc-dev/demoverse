<?php

namespace Tests\Feature\Projects;

use App\Models\CollaborationRequest;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectVisibilityTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    public function test_guests_can_view_published_public_and_unlisted_projects(): void
    {
        $public = Project::factory()->published()->create(['title' => 'Public Film']);
        $unlisted = Project::factory()->published()->create(['title' => 'Unlisted Film', 'visibility' => 'unlisted']);

        $this->get(route('projects.show', $public))->assertOk()->assertSee('Public Film')->assertViewHas('joinState', 'guest');
        $this->get(route('projects.show', $unlisted))->assertOk()->assertSee('Unlisted Film');
    }

    public function test_drafts_return_404_for_guests_and_strangers(): void
    {
        $draft = Project::factory()->create();

        $this->get(route('projects.show', $draft))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('projects.show', $draft))->assertNotFound();
    }

    public function test_private_projects_return_404_for_guests_and_strangers(): void
    {
        $private = Project::factory()->published()->private()->create();

        $this->get(route('projects.show', $private))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('projects.show', $private))->assertNotFound();
    }

    public function test_owner_and_members_can_view_drafts_and_private_projects(): void
    {
        $draft = Project::factory()->create(['title' => 'Draft In Progress']);
        $private = Project::factory()->published()->private()->create(['title' => 'Private Production']);
        $draftMember = $this->addMember($draft);
        $privateMember = $this->addMember($private);

        $this->actingAs($draft->owner)->get(route('projects.show', $draft))->assertOk()->assertViewHas('joinState', 'owner');
        $this->actingAs($draftMember)->get(route('projects.show', $draft))->assertOk()->assertSee('Draft In Progress');
        $this->actingAs($privateMember)->get(route('projects.show', $private))->assertOk()
            ->assertSee('Private Production')
            ->assertViewHas('joinState', 'member');
    }

    public function test_join_state_reflects_the_viewers_relationship_to_the_project(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs(User::factory()->create())->get(route('projects.show', $project))->assertViewHas('joinState', 'can_request');

        $pending = User::factory()->create();
        CollaborationRequest::create(['project_id' => $project->id, 'user_id' => $pending->id, 'desired_role' => 'Animator', 'status' => 'pending']);
        $this->actingAs($pending)->get(route('projects.show', $project))->assertViewHas('joinState', 'pending');

        $rejected = User::factory()->create();
        CollaborationRequest::create(['project_id' => $project->id, 'user_id' => $rejected->id, 'desired_role' => 'Animator', 'status' => 'rejected']);
        $this->actingAs($rejected)->get(route('projects.show', $project))->assertViewHas('joinState', 'rejected');

        $closed = Project::factory()->published()->create(['collaboration_status' => 'closed']);
        $this->actingAs(User::factory()->create())->get(route('projects.show', $closed))->assertViewHas('joinState', 'closed');
    }

    public function test_only_editors_can_open_the_edit_page(): void
    {
        $project = Project::factory()->published()->create();
        $editor = $this->addMember($project, canEdit: true);
        $viewerOnly = $this->addMember($project);

        $this->get(route('projects.edit', $project))->assertRedirect(route('login'));

        $this->actingAs($project->owner)->get(route('projects.edit', $project))->assertOk();
        $this->actingAs($editor)->get(route('projects.edit', $project))->assertOk();
        $this->actingAs($viewerOnly)->get(route('projects.edit', $project))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('projects.edit', $project))->assertForbidden();
    }

    public function test_only_the_owner_can_open_the_manage_page(): void
    {
        $project = Project::factory()->published()->create();
        $editor = $this->addMember($project, canEdit: true);
        $pending = User::factory()->create(['name' => 'Pending Person']);
        CollaborationRequest::create(['project_id' => $project->id, 'user_id' => $pending->id, 'desired_role' => 'Animator', 'status' => 'pending']);

        $this->actingAs($project->owner)->get(route('projects.manage', $project))
            ->assertOk()
            ->assertSee('Pending Person')
            ->assertViewHas('pending', fn ($pending) => $pending->count() === 1)
            ->assertViewHas('members', fn ($members) => $members->first()->is($project->owner) && $members->count() === 2);

        $this->actingAs($editor)->get(route('projects.manage', $project))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('projects.manage', $project))->assertForbidden();
    }

    public function test_my_projects_lists_owned_collaborating_and_requested_projects(): void
    {
        $me = User::factory()->create();

        $owned = Project::factory()->for($me, 'owner')->create(['title' => 'Owned Draft']);
        $collaborating = Project::factory()->published()->create(['title' => 'Joined Project']);
        $this->addMember($collaborating, $me);
        $requested = Project::factory()->published()->create(['title' => 'Requested Project']);
        CollaborationRequest::create(['project_id' => $requested->id, 'user_id' => $me->id, 'desired_role' => 'Animator', 'status' => 'pending']);
        Project::factory()->published()->create(['title' => 'Someone Else Project']);

        $this->actingAs($me)->get(route('projects.mine'))
            ->assertOk()
            ->assertViewHas('owned', fn ($projects) => $projects->pluck('id')->all() === [$owned->id])
            ->assertViewHas('collaborating', fn ($projects) => $projects->pluck('id')->all() === [$collaborating->id])
            ->assertViewHas('requests', fn ($requests) => $requests->pluck('project_id')->all() === [$requested->id])
            ->assertDontSee('Someone Else Project');
    }

    public function test_my_projects_requires_authentication(): void
    {
        $this->get(route('projects.mine'))->assertRedirect(route('login'));
    }
}
