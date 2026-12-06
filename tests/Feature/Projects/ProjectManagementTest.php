<?php

namespace Tests\Feature\Projects;

use App\Enums\CollaborationStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Models\ActivityEvent;
use App\Models\Category;
use App\Models\Project;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectManagementTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    /**
     * A stored project-kind upload owned by the user, with a real file on the fake disk.
     */
    private function projectUpload(User $user, string $path): Upload
    {
        Storage::disk('public')->put($path, 'image-bytes');

        return Upload::create([
            'user_id' => $user->id,
            'kind' => 'project',
            'disk' => 'public',
            'path' => $path,
            'original_name' => 'cover.png',
            'mime' => 'image/png',
            'size' => 11,
        ]);
    }

    public function test_guests_are_redirected_from_the_create_page(): void
    {
        $this->get(route('projects.create'))->assertRedirect(route('login'));
    }

    public function test_unverified_users_cannot_create_projects(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('projects.create'))->assertRedirect(route('verification.notice'));
        $this->actingAs($user)->post(route('projects.store'), $this->projectPayload())->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Project::count());
    }

    public function test_verified_users_can_open_the_create_page(): void
    {
        $this->actingAs(User::factory()->create())->get(route('projects.create'))->assertOk();
    }

    public function test_saving_a_draft_creates_an_unpublished_project_with_the_owner_on_the_team(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('projects.store'), $this->projectPayload([
            'intent' => 'draft',
            'other_skills' => 'Compositing, animation',
        ]));

        $project = Project::sole();

        $response->assertRedirect(route('projects.edit', $project))->assertSessionHas('success', 'Draft saved');

        $this->assertSame(ProjectStatus::Draft, $project->status);
        $this->assertNull($project->published_at);
        $this->assertSame($user->id, $project->user_id);
        $this->assertSame('Moonlit Shrine Short Film', $project->title);
        $this->assertSame(5, $project->max_team_size);
        $this->assertSame(CollaborationStatus::Open, $project->collaboration_status);
        $this->assertSame(['https://example.com/board'], $project->external_links);
        $this->assertEqualsCanonicalizing(['animation', 'background-painting', 'compositing'], $project->skills->pluck('slug')->all());

        $owner = $project->members()->sole();
        $this->assertTrue($owner->is($user));
        $this->assertSame('owner', $owner->pivot->role);
        $this->assertTrue((bool) $owner->pivot->can_edit);

        $this->assertSame(0, ActivityEvent::count());
    }

    public function test_drafts_may_be_saved_without_skills(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('projects.store'), $this->projectPayload(['intent' => 'draft', 'skills' => []]))
            ->assertOk()
            ->assertJson(['message' => 'Draft saved']);

        $this->assertSame(ProjectStatus::Draft, Project::sole()->status);
    }

    public function test_publishing_on_create_publishes_and_logs_activity(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('projects.store'), $this->projectPayload(['intent' => 'publish']));

        $project = Project::sole();

        $response->assertOk()->assertExactJson([
            'message' => 'Project published',
            'redirect' => route('projects.show', $project),
        ]);

        $this->assertSame(ProjectStatus::Published, $project->status);
        $this->assertNotNull($project->published_at);

        $event = ActivityEvent::sole();
        $this->assertSame('project.published', $event->type);
        $this->assertSame($user->id, $event->user_id);
        $this->assertSame($project->id, $event->subject_id);
    }

    public function test_publishing_requires_at_least_one_skill(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('projects.store'), $this->projectPayload(['intent' => 'publish', 'skills' => [], 'other_skills' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['skills' => 'Add at least one skill you are looking for before publishing.']);

        $this->assertSame(0, Project::count());
    }

    public function test_store_validates_required_fields_and_formats(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('projects.store'), [
            'intent' => 'launch',
            'title' => '',
            'description' => 'Too short',
            'category_id' => 999,
            'stage' => 'idea',
            'progress' => 101,
            'max_team_size' => 1,
            'visibility' => 'secret',
            'external_links' => ['http://insecure.example.com'],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'intent',
                'title',
                'description' => 'Describe the project in at least 30 characters so collaborators know what it is about.',
                'category_id' => 'Choose a category from the list.',
                'stage',
                'progress',
                'max_team_size',
                'visibility',
                'external_links.0' => 'Links must be complete https:// addresses.',
            ]);

        $this->assertSame(0, Project::count());
    }

    public function test_store_limits_links_and_skills(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('projects.store'), $this->projectPayload([
                'external_links' => ['https://a.test', 'https://b.test', 'https://c.test', 'https://d.test'],
                'skills' => array_map(fn (int $i) => 'Skill '.$i, range(1, 10)),
                'other_skills' => implode(',', array_map(fn (int $i) => 'Other '.$i, range(1, 6))),
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'external_links' => 'Add up to 3 links.',
                'skills' => 'Choose up to 15 skills in total (including other skills).',
            ]);
    }

    public function test_owner_can_update_content_and_settings(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 4]);
        $this->attachSkills($project, ['Animation']);
        $category = Category::factory()->create();

        $this->actingAs($project->owner)
            ->putJson(route('projects.update', $project), $this->projectPayload([
                'title' => 'Renamed Film',
                'category_id' => $category->id,
                'skills' => ['Lighting'],
                'max_team_size' => 8,
                'collaboration_open' => null,
                'visibility' => 'unlisted',
            ]))
            ->assertOk()
            ->assertExactJson(['message' => 'Changes saved', 'redirect' => route('projects.show', $project)]);

        $project->refresh();
        $this->assertSame('Renamed Film', $project->title);
        $this->assertSame($category->id, $project->category_id);
        $this->assertSame(8, $project->max_team_size);
        $this->assertSame(CollaborationStatus::Closed, $project->collaboration_status);
        $this->assertSame(ProjectVisibility::Unlisted, $project->visibility);
        $this->assertSame(['lighting'], $project->skills->pluck('slug')->all());
    }

    public function test_owner_can_publish_a_draft_through_the_edit_form(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($project->owner)
            ->putJson(route('projects.update', $project), $this->projectPayload(['intent' => 'publish']))
            ->assertOk()
            ->assertJson(['message' => 'Project published', 'redirect' => route('projects.show', $project)]);

        $project->refresh();
        $this->assertSame(ProjectStatus::Published, $project->status);
        $this->assertNotNull($project->published_at);
        $this->assertSame(1, ActivityEvent::where('type', 'project.published')->count());
    }

    public function test_team_size_cannot_be_lowered_below_the_current_team(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 5]);
        $this->addMember($project);
        $this->addMember($project);

        $this->actingAs($project->owner)
            ->putJson(route('projects.update', $project), $this->projectPayload(['max_team_size' => 2]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['max_team_size' => 'The team size cannot be smaller than 3 (your current team, owner included).']);

        $this->assertSame(5, $project->fresh()->max_team_size);
    }

    public function test_editing_collaborators_change_content_but_not_owner_settings(): void
    {
        $project = Project::factory()->published()->create(['max_team_size' => 4, 'collaboration_status' => 'open']);
        $editor = $this->addMember($project, canEdit: true);

        $this->actingAs($editor)
            ->putJson(route('projects.update', $project), $this->projectPayload([
                'title' => 'Editor Title',
                'max_team_size' => 12,
                'collaboration_open' => null,
                'visibility' => 'private',
                'status' => 'draft',
            ]))
            ->assertOk()
            ->assertJson(['message' => 'Changes saved']);

        $project->refresh();
        $this->assertSame('Editor Title', $project->title);
        $this->assertSame(4, $project->max_team_size);
        $this->assertSame(CollaborationStatus::Open, $project->collaboration_status);
        $this->assertSame(ProjectVisibility::Public, $project->visibility);
        $this->assertSame(ProjectStatus::Published, $project->status);
    }

    public function test_editing_collaborators_cannot_publish_a_draft(): void
    {
        $project = Project::factory()->create();
        $editor = $this->addMember($project, canEdit: true);

        $this->actingAs($editor)
            ->putJson(route('projects.update', $project), $this->projectPayload(['intent' => 'publish']))
            ->assertOk()
            ->assertExactJson(['message' => 'Draft saved', 'redirect' => null]);

        $this->assertSame(ProjectStatus::Draft, $project->fresh()->status);
        $this->assertNull($project->fresh()->published_at);
    }

    public function test_members_without_edit_rights_and_strangers_cannot_update(): void
    {
        $project = Project::factory()->published()->create(['title' => 'Original']);
        $member = $this->addMember($project);

        $this->actingAs($member)->putJson(route('projects.update', $project), $this->projectPayload())->assertForbidden();
        $this->actingAs(User::factory()->create())->putJson(route('projects.update', $project), $this->projectPayload())->assertForbidden();

        $this->assertSame('Original', $project->fresh()->title);
    }

    public function test_replacing_the_cover_deletes_the_old_file(): void
    {
        Storage::fake('public');

        $project = Project::factory()->published()->create();
        $this->attachSkills($project, ['Animation']);
        $old = $this->projectUpload($project->owner, 'projects/old.png');
        $project->update(['cover_path' => $old->path]);
        $new = $this->projectUpload($project->owner, 'projects/new.png');

        $this->actingAs($project->owner)
            ->putJson(route('projects.update', $project), $this->projectPayload(['cover_upload_id' => $new->id]))
            ->assertOk();

        $this->assertSame('projects/new.png', $project->fresh()->cover_path);
        $this->assertNotNull($new->fresh()->attached_at);
        Storage::disk('public')->assertMissing('projects/old.png');
        Storage::disk('public')->assertExists('projects/new.png');
        $this->assertModelMissing($old);
    }

    public function test_removing_the_cover_clears_it_and_deletes_the_file(): void
    {
        Storage::fake('public');

        $project = Project::factory()->published()->create();
        $old = $this->projectUpload($project->owner, 'projects/old.png');
        $project->update(['cover_path' => $old->path]);

        $this->actingAs($project->owner)
            ->putJson(route('projects.update', $project), $this->projectPayload(['remove_cover_upload_id' => '1']))
            ->assertOk();

        $this->assertNull($project->fresh()->cover_path);
        Storage::disk('public')->assertMissing('projects/old.png');
    }

    public function test_owner_can_delete_a_project_and_its_cover(): void
    {
        Storage::fake('public');

        $project = Project::factory()->published()->create();
        $upload = $this->projectUpload($project->owner, 'projects/cover.png');
        $project->update(['cover_path' => $upload->path]);
        ActivityEvent::create(['user_id' => $project->user_id, 'type' => 'project.published', 'subject_type' => $project->getMorphClass(), 'subject_id' => $project->id, 'data' => [], 'created_at' => now()]);

        $this->actingAs($project->owner)
            ->delete(route('projects.destroy', $project))
            ->assertRedirect(route('projects.mine'))
            ->assertSessionHas('success', 'Project deleted');

        $this->assertModelMissing($project);
        $this->assertSame(0, ActivityEvent::count());
        Storage::disk('public')->assertMissing('projects/cover.png');
    }

    public function test_editors_and_strangers_cannot_delete_a_project(): void
    {
        $project = Project::factory()->published()->create();
        $editor = $this->addMember($project, canEdit: true);

        $this->actingAs($editor)->deleteJson(route('projects.destroy', $project))->assertForbidden();
        $this->actingAs(User::factory()->create())->deleteJson(route('projects.destroy', $project))->assertForbidden();

        $this->assertModelExists($project);
    }

    public function test_owner_can_publish_a_complete_draft(): void
    {
        $project = Project::factory()->create();
        $this->attachSkills($project, ['Animation']);

        $this->actingAs($project->owner)
            ->postJson(route('projects.publish', $project))
            ->assertOk()
            ->assertExactJson(['message' => 'Project published', 'redirect' => route('projects.show', $project)]);

        $this->assertTrue($project->fresh()->isPublished());
        $this->assertSame(1, ActivityEvent::where('type', 'project.published')->count());
    }

    public function test_publish_route_rejects_incomplete_drafts(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($project->owner)
            ->postJson(route('projects.publish', $project))
            ->assertUnprocessable()
            ->assertJsonPath('issues', ['Add at least one skill you are looking for.']);

        $this->assertFalse($project->fresh()->isPublished());
    }

    public function test_publish_route_rejects_already_published_projects(): void
    {
        $project = Project::factory()->published()->create();

        $this->actingAs($project->owner)
            ->postJson(route('projects.publish', $project))
            ->assertUnprocessable()
            ->assertExactJson(['message' => 'This project is already published.']);
    }

    public function test_only_the_owner_may_use_the_publish_route(): void
    {
        $project = Project::factory()->create();
        $this->attachSkills($project, ['Animation']);
        $editor = $this->addMember($project, canEdit: true);

        $this->actingAs($editor)->postJson(route('projects.publish', $project))->assertForbidden();

        $this->assertFalse($project->fresh()->isPublished());
    }
}
