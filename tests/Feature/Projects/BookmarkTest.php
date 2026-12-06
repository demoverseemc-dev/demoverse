<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    public function test_toggling_saves_and_unsaves_a_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->published()->create();

        $this->actingAs($user)
            ->postJson(route('projects.bookmark', $project))
            ->assertOk()
            ->assertExactJson(['message' => 'Project saved', 'redirect' => null, 'saved' => true]);

        $this->assertTrue($user->hasSavedProject($project));
        $this->assertDatabaseHas('saved_projects', ['user_id' => $user->id, 'project_id' => $project->id]);

        $this->actingAs($user)
            ->postJson(route('projects.bookmark', $project))
            ->assertOk()
            ->assertExactJson(['message' => 'Removed from saved', 'redirect' => null, 'saved' => false]);

        $this->assertDatabaseMissing('saved_projects', ['user_id' => $user->id, 'project_id' => $project->id]);
    }

    public function test_unlisted_projects_can_be_saved(): void
    {
        $project = Project::factory()->published()->create(['visibility' => 'unlisted']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('projects.bookmark', $project))
            ->assertOk()
            ->assertJson(['saved' => true]);
    }

    public function test_strangers_cannot_save_drafts_or_private_projects(): void
    {
        $user = User::factory()->create();
        $draft = Project::factory()->create();
        $private = Project::factory()->published()->private()->create();

        $this->actingAs($user)->postJson(route('projects.bookmark', $draft))->assertNotFound();
        $this->actingAs($user)->postJson(route('projects.bookmark', $private))->assertNotFound();

        $this->assertSame(0, $user->savedProjects()->count());
    }

    public function test_team_members_can_save_their_private_project(): void
    {
        $project = Project::factory()->published()->private()->create();
        $member = $this->addMember($project);

        $this->actingAs($member)->postJson(route('projects.bookmark', $project))->assertOk()->assertJson(['saved' => true]);

        $this->assertTrue($member->hasSavedProject($project));
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $project = Project::factory()->published()->create();

        $this->post(route('projects.bookmark', $project))->assertRedirect(route('login'));
        $this->get(route('saved.index'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('saved_projects', 0);
    }

    public function test_saved_page_lists_only_projects_the_user_can_still_open(): void
    {

        $user = User::factory()->create();
        $visible = Project::factory()->published()->create(['title' => 'Still Public']);
        $nowPrivate = Project::factory()->published()->private()->create(['title' => 'Went Private']);
        $nowDraft = Project::factory()->create(['title' => 'Back To Draft']);
        $privateButMember = Project::factory()->published()->private()->create(['title' => 'My Team Secret']);
        $this->addMember($privateButMember, $user);
        Project::factory()->published()->create(['title' => 'Never Saved']);

        foreach ([$visible, $nowPrivate, $nowDraft, $privateButMember] as $project) {
            $user->savedProjects()->attach($project->id, ['created_at' => now()]);
        }

        $response = $this->actingAs($user)->get(route('saved.index'))
            ->assertOk()
            ->assertSee('Still Public')
            ->assertSee('My Team Secret')
            ->assertDontSee('Went Private')
            ->assertDontSee('Back To Draft')
            ->assertDontSee('Never Saved');

        $projects = collect($response->viewData('projects')->items());
        $this->assertEqualsCanonicalizing([$visible->id, $privateButMember->id], $projects->pluck('id')->all());
        $this->assertTrue($projects->every(fn (Project $project) => (bool) $project->is_saved));
    }
}
