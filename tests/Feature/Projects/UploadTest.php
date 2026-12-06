<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadTest extends TestCase
{
    use InteractsWithProjects, RefreshDatabase;

    /**
     * A real 1x1 PNG. UploadedFile::fake()->image() needs the GD extension, which this environment lacks.
     */
    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function fakeImage(string $name = 'cover.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_1X1));
    }

    public function test_a_valid_image_is_stored_and_returns_its_id_and_url(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertCreated()
            ->assertJsonStructure(['id', 'url']);

        $upload = Upload::sole();

        $response->assertExactJson(['id' => $upload->id, 'url' => Storage::disk('public')->url($upload->path)]);

        $this->assertSame($user->id, $upload->user_id);
        $this->assertSame('project', $upload->kind);
        $this->assertStringStartsWith('projects/'.now()->format('Y/m').'/', $upload->path);
        $this->assertStringEndsWith('.png', $upload->path);
        $this->assertSame(1, $upload->width);
        $this->assertNull($upload->attached_at);
        Storage::disk('public')->assertExists($upload->path);
    }

    public function test_non_image_files_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('uploads.store'), [
                'file' => UploadedFile::fake()->createWithContent('notes.pdf', '%PDF-1.4 not an image'),
                'kind' => 'project',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->assertSame(0, Upload::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_images_over_the_size_limit_are_rejected(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson(route('uploads.store'), [
                'file' => $this->fakeImage()->size(config('demoverse.uploads.max_kb') + 1),
                'kind' => 'project',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file' => 'That image is too large. The limit is 8 MB.']);

        $this->assertSame(0, Upload::count());
    }

    public function test_unknown_kinds_and_missing_files_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'banner'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kind']);

        $this->actingAs($user)
            ->postJson(route('uploads.store'), ['kind' => 'project'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file']);

        $this->assertSame(0, Upload::count());
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->post(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertRedirect(route('login'));

        $this->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertUnauthorized();

        $this->assertSame(0, Upload::count());
    }

    public function test_unverified_users_cannot_upload(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->post(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertRedirect(route('verification.notice'));

        $this->assertSame(0, Upload::count());
    }

    public function test_an_owned_project_upload_becomes_the_cover_of_a_new_project(): void
    {
        $user = User::factory()->create();

        $uploadId = $this->actingAs($user)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertCreated()
            ->json('id');

        $this->actingAs($user)
            ->postJson(route('projects.store'), $this->projectPayload(['intent' => 'publish', 'cover_upload_id' => $uploadId]))
            ->assertOk();

        $upload = Upload::findOrFail($uploadId);
        $this->assertSame($upload->path, Project::sole()->cover_path);
        $this->assertNotNull($upload->attached_at);
    }

    public function test_another_users_upload_cannot_be_claimed_when_creating_a_project(): void
    {
        $owner = User::factory()->create();
        $thief = User::factory()->create();

        $uploadId = $this->actingAs($owner)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage(), 'kind' => 'project'])
            ->assertCreated()
            ->json('id');

        $this->actingAs($thief)
            ->postJson(route('projects.store'), $this->projectPayload(['cover_upload_id' => $uploadId]))
            ->assertUnprocessable();

        $this->assertSame(0, Project::count());
        $this->assertNull(Upload::findOrFail($uploadId)->attached_at);
    }

    public function test_an_upload_of_another_kind_cannot_be_used_as_a_project_cover(): void
    {
        $user = User::factory()->create();

        $uploadId = $this->actingAs($user)
            ->postJson(route('uploads.store'), ['file' => $this->fakeImage('me.png'), 'kind' => 'avatar'])
            ->assertCreated()
            ->json('id');

        $this->actingAs($user)
            ->postJson(route('projects.store'), $this->projectPayload(['cover_upload_id' => $uploadId]))
            ->assertUnprocessable();

        $this->assertSame(0, Project::count());
        $this->assertNull(Upload::findOrFail($uploadId)->attached_at);
    }
}
