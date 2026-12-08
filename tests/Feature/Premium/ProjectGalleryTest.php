<?php

namespace Tests\Feature\Premium;

use App\Enums\MediaType;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Subscription;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectGalleryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A real 1x1 PNG (GD is not available to build one with UploadedFile::fake()->image()).
     */
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function photo(string $name = 'still.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_1X1));
    }

    private function premiumMember(): User
    {
        return Subscription::factory()->create()->user;
    }

    private function fillGallery(Project $project, int $count): void
    {
        ProjectMedia::factory()->count($count)->sequence(fn ($sequence) => ['position' => $sequence->index])->create(['project_id' => $project->id]);
    }

    public function test_the_owner_adds_a_photo_and_it_is_stored_and_listed(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($owner)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo(), 'caption' => 'Key frame'])
            ->assertCreated()
            ->assertJsonPath('media.type', 'image')
            ->assertJsonPath('media.caption', 'Key frame')
            ->assertJsonPath('usage.used', 1)
            ->assertJsonPath('usage.limit', 10);

        $media = ProjectMedia::sole();
        $this->assertSame(MediaType::Image, $media->type);
        $this->assertSame('public', $media->disk);
        $this->assertSame($owner->id, $media->user_id);
        Storage::disk('public')->assertExists($media->path);
        $this->assertStringStartsWith('projects/gallery/', $media->path);
        $this->assertSame($media->url(), $response->json('media.url'));
        $this->assertNotNull(Upload::where('path', $media->path)->value('attached_at'));
    }

    public function test_free_projects_hold_ten_photos_and_show_the_upgrade_prompt(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $this->fillGallery($project, 10);

        $this->actingAs($owner)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'photos_per_project')
            ->assertJsonPath('errors.file.0', 'Free galleries hold 10 photos. Remove one, or upgrade to Premium for up to 30 per project.');

        $this->assertSame(10, $project->media()->count());
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_premium_projects_hold_thirty_photos(): void
    {
        $owner = $this->premiumMember();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $this->fillGallery($project, 10);

        $this->actingAs($owner)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])
            ->assertCreated()
            ->assertJsonPath('usage.limit', 30);

        $this->fillGallery($project, 19);

        $this->actingAs($owner)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'This gallery is full (30 photos). Remove a photo to add another.');
    }

    public function test_videos_do_not_count_towards_the_photo_limit(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $this->fillGallery($project, 9);
        ProjectMedia::factory()->video()->count(3)->create(['project_id' => $project->id]);

        $this->actingAs($owner)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])
            ->assertCreated()
            ->assertJsonPath('usage.used', 10);
    }

    public function test_the_limit_follows_the_project_owners_plan_for_team_editors(): void
    {
        $owner = $this->premiumMember();
        $editor = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $project->members()->attach($editor, ['role' => 'member', 'can_edit' => true, 'joined_at' => now()]);
        $this->fillGallery($project, 10);

        $this->actingAs($editor)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])
            ->assertCreated()
            ->assertJsonPath('usage.limit', 30);

        $this->assertSame($editor->id, ProjectMedia::latest('id')->first()->user_id);
    }

    public function test_people_who_cannot_edit_the_project_cannot_change_its_gallery(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $media = ProjectMedia::factory()->create(['project_id' => $project->id]);
        $viewer = User::factory()->create();
        $project->members()->attach($viewer, ['role' => 'member', 'can_edit' => false, 'joined_at' => now()]);

        $this->actingAs($viewer)->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])->assertForbidden();
        $this->actingAs($viewer)->patchJson(route('projects.media.update', [$project, $media]), ['caption' => 'Hacked'])->assertForbidden();
        $this->actingAs($viewer)->putJson(route('projects.media.reorder', $project), ['order' => [$media->id]])->assertForbidden();
        $this->actingAs($viewer)->deleteJson(route('projects.media.destroy', [$project, $media]))->assertForbidden();

        $this->assertNull($media->fresh()->caption);
        $this->assertModelExists($media);
    }

    public function test_guests_are_sent_to_sign_in(): void
    {
        $project = Project::factory()->create();

        $this->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])->assertUnauthorized();
    }

    public function test_media_from_another_project_is_not_found(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $other = ProjectMedia::factory()->create();

        $this->actingAs($owner)->deleteJson(route('projects.media.destroy', [$project, $other]))->assertNotFound();
        $this->assertModelExists($other);
    }

    public function test_the_gallery_can_be_reordered(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $this->fillGallery($project, 3);
        [$first, $second, $third] = $project->media()->pluck('id')->all();

        $this->actingAs($owner)
            ->putJson(route('projects.media.reorder', $project), ['order' => [$third, $first, $second]])
            ->assertOk();

        $this->assertSame([$third, $first, $second], $project->media()->pluck('id')->all());
    }

    public function test_reordering_with_a_stale_list_is_rejected(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $this->fillGallery($project, 3);
        $ids = $project->media()->pluck('id')->all();

        $this->actingAs($owner)
            ->putJson(route('projects.media.reorder', $project), ['order' => [$ids[1], $ids[0]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('order');

        $this->assertSame($ids, $project->media()->pluck('id')->all());
    }

    public function test_captions_can_be_edited_and_cleared(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $media = ProjectMedia::factory()->create(['project_id' => $project->id]);

        $this->actingAs($owner)->patchJson(route('projects.media.update', [$project, $media]), ['caption' => 'Color pass'])->assertOk();
        $this->assertSame('Color pass', $media->fresh()->caption);

        $this->actingAs($owner)->patchJson(route('projects.media.update', [$project, $media]), ['caption' => ''])->assertOk();
        $this->assertNull($media->fresh()->caption);
    }

    public function test_removing_media_deletes_its_files(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $video = ProjectMedia::factory()->video()->create(['project_id' => $project->id]);
        Storage::disk('public')->put($video->path, 'video');
        Storage::disk('public')->put($video->thumbnail_path, 'poster');

        $this->actingAs($owner)
            ->deleteJson(route('projects.media.destroy', [$project, $video]))
            ->assertOk()
            ->assertJsonPath('message', 'Video removed');

        $this->assertModelMissing($video);
        Storage::disk('public')->assertMissing([$video->path, $video->thumbnail_path]);
    }

    public function test_deleting_a_project_deletes_its_gallery_files(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $media = ProjectMedia::factory()->create(['project_id' => $project->id]);
        Storage::disk('public')->put($media->path, 'image');

        $this->actingAs($owner)->delete(route('projects.destroy', $project));

        $this->assertModelMissing($project);
        $this->assertModelMissing($media);
        Storage::disk('public')->assertMissing($media->path);
    }

    public function test_media_is_kept_and_shown_after_premium_ends_but_new_photos_wait_for_a_free_slot(): void
    {
        $owner = $this->premiumMember();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $this->fillGallery($project, 12);
        $owner->subscription->forceFill(['expires_at' => now()->subDay()])->save();
        $owner->forceFill(['premium_expires_at' => now()->subDay()])->save();

        $this->actingAs($owner)
            ->postJson(route('projects.media.photos.store', $project), ['file' => $this->photo()])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'photos_per_project');

        $this->assertSame(12, $project->media()->count());
        $this->get(route('projects.show', $project))->assertOk()->assertSee($project->media()->first()->url(), false);
    }

    public function test_the_project_page_shows_the_gallery_and_its_viewer(): void
    {
        $project = Project::factory()->published()->create();
        $photo = ProjectMedia::factory()->create(['project_id' => $project->id, 'caption' => 'Turnaround sheet']);
        $video = ProjectMedia::factory()->video(125)->create(['project_id' => $project->id, 'position' => 1]);

        $this->get(route('projects.show', $project))
            ->assertOk()
            ->assertSee($photo->url(), false)
            ->assertSee('Turnaround sheet')
            ->assertSee($video->thumbnailUrl(), false)
            ->assertSee('2:05')
            ->assertSee('data-gallery-viewer', false)
            ->assertSee('preload="none"', false);
    }
}
