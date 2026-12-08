<?php

namespace Tests\Feature\Premium;

use App\Enums\MediaType;
use App\Jobs\ProcessProjectVideo;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Subscription;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\FakeVideo;
use Tests\TestCase;

class VideoUploadTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
    }

    private function premiumMember(): User
    {
        return Subscription::factory()->create()->user;
    }

    private function start(User $user, Project $project, string $bytes, string $type = 'video/mp4', string $name = 'reel.mp4'): TestResponse
    {
        return $this->actingAs($user)->postJson(route('projects.videos.start', $project), [
            'name' => $name,
            'size' => strlen($bytes),
            'type' => $type,
        ]);
    }

    private function sendChunk(User $user, Project $project, string $id, int $offset, string $bytes): TestResponse
    {
        return $this->actingAs($user)->call(
            'POST',
            route('projects.videos.chunk', [$project, $id, 'offset' => $offset]),
            server: ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/octet-stream'],
            content: $bytes,
        );
    }

    private function complete(User $user, Project $project, string $id, array $data = []): TestResponse
    {
        return $this->actingAs($user)->postJson(route('projects.videos.complete', [$project, $id]), $data);
    }

    /**
     * Start → chunks → complete, the way the browser does it.
     */
    private function uploadVideo(User $user, Project $project, string $bytes, string $type = 'video/mp4', array $data = []): TestResponse
    {
        $id = $this->start($user, $project, $bytes, $type)->assertCreated()->json('id');

        // At least 1 KB per chunk, and never more than ~20 chunks (the chunk route is rate limited).
        $chunkSize = max(1024, (int) ceil(strlen($bytes) / 20));

        foreach (str_split($bytes, $chunkSize) as $index => $chunk) {
            $this->sendChunk($user, $project, $id, $index * $chunkSize, $chunk)->assertOk();
        }

        return $this->complete($user, $project, $id, $data);
    }

    private function thumbnailUpload(User $user): string
    {
        return $this->actingAs($user)
            ->postJson(route('uploads.store'), [
                'file' => UploadedFile::fake()->createWithContent('poster.png', base64_decode(self::PNG_1X1)),
                'kind' => 'video_thumbnail',
            ])
            ->assertCreated()
            ->json('id');
    }

    public function test_a_video_is_uploaded_in_chunks_with_its_thumbnail(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $bytes = FakeVideo::mp4(95, padBytes: 5000);

        $this->uploadVideo($owner, $project, $bytes, data: ['thumbnail_upload_id' => $this->thumbnailUpload($owner), 'caption' => 'Walk cycle'])
            ->assertCreated()
            ->assertJsonPath('media.type', 'video')
            ->assertJsonPath('media.duration', '1:35')
            ->assertJsonPath('media.caption', 'Walk cycle');

        $video = ProjectMedia::sole();
        $this->assertSame(MediaType::Video, $video->type);
        $this->assertSame(95, $video->duration_seconds);
        $this->assertSame('video/mp4', $video->mime);
        // The gallery item's size covers the video and its poster frame.
        $this->assertSame(strlen($bytes) + (int) Upload::where('path', $video->thumbnail_path)->value('size'), $video->size);
        $this->assertSame('public', $video->disk);
        $this->assertStringEndsWith('.mp4', $video->path);
        $this->assertSame($bytes, Storage::disk('public')->get($video->path));
        $this->assertNotNull($video->thumbnail_path);
        Storage::disk('public')->assertExists($video->thumbnail_path);

        // Counted against the uploader's storage; temporary chunks are cleaned up.
        $this->assertSame(strlen($bytes), (int) Upload::where('path', $video->path)->value('size'));
        $this->assertSame([], Storage::disk('local')->allFiles('video-chunks'));
    }

    public function test_webm_and_quicktime_videos_are_accepted(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::webm(12.5), 'video/webm')->assertCreated();
        $this->uploadVideo($owner, $project, FakeVideo::mp4(20, brand: 'qt  '), 'video/quicktime')->assertCreated();

        $this->assertSame(['video/webm', 'video/quicktime'], ProjectMedia::orderBy('id')->pluck('mime')->all());
        $this->assertSame([13, 20], ProjectMedia::orderBy('id')->pluck('duration_seconds')->all());
    }

    public function test_browser_and_screen_recordings_are_accepted(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $fixtures = __DIR__.'/../../Fixtures/videos/';

        $this->uploadVideo($owner, $project, file_get_contents($fixtures.'browser-recording.webm'), 'video/webm')->assertCreated();
        $this->uploadVideo($owner, $project, file_get_contents($fixtures.'browser-recording.mp4'), 'video/mp4')->assertCreated();
        $this->uploadVideo($owner, $project, FakeVideo::liveWebm(150), 'video/webm')->assertCreated();

        $this->assertSame([4, 5, 150], ProjectMedia::orderBy('id')->pluck('duration_seconds')->all());

        // The length limit applies to them too.
        $this->uploadVideo($owner, $project, FakeVideo::fragmentedMp4(200), 'video/mp4')
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'video_length');
    }

    public function test_free_videos_are_limited_to_three_minutes(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::mp4(181))
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'video_length')
            ->assertJsonPath('errors.file.0', 'Free plan videos can be up to 3 min. Upgrade to Premium for videos up to 15 min.');

        $this->assertSame(0, ProjectMedia::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles('video-chunks'));

        $this->uploadVideo($owner, $project, FakeVideo::mp4(180))->assertCreated();
    }

    public function test_premium_videos_can_be_fifteen_minutes(): void
    {
        $owner = $this->premiumMember();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::mp4(14 * 60))->assertCreated();

        $this->uploadVideo($owner, $project, FakeVideo::mp4(15 * 60 + 5))
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'video_length')
            ->assertJsonPath('errors.file.0', 'Videos can be up to 15 min long.');
    }

    public function test_the_size_limit_is_checked_before_any_bytes_are_sent(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($owner)
            ->postJson(route('projects.videos.start', $project), ['name' => 'big.mp4', 'size' => 100 * 1024 ** 2 + 1, 'type' => 'video/mp4'])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'video_size')
            ->assertJsonPath('errors.file.0', 'Free plan videos can be up to 100 MB. Upgrade to Premium for up to 500 MB.');

        $premium = $this->premiumMember();
        $premiumProject = Project::factory()->create(['user_id' => $premium->id]);

        $this->actingAs($premium)
            ->postJson(route('projects.videos.start', $premiumProject), ['name' => 'big.mp4', 'size' => 100 * 1024 ** 2 + 1, 'type' => 'video/mp4'])
            ->assertCreated();

        $this->actingAs($premium)
            ->postJson(route('projects.videos.start', $premiumProject), ['name' => 'huge.mp4', 'size' => 500 * 1024 ** 2 + 1, 'type' => 'video/mp4'])
            ->assertUnprocessable()
            ->assertJsonPath('plan_limit.key', 'video_size');
    }

    public function test_the_limits_follow_the_project_owners_plan(): void
    {
        $owner = $this->premiumMember();
        $editor = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $project->members()->attach($editor, ['role' => 'member', 'can_edit' => true, 'joined_at' => now()]);

        $this->uploadVideo($editor, $project, FakeVideo::mp4(10 * 60))->assertCreated();

        $this->assertSame($editor->id, ProjectMedia::sole()->user_id);
        $this->assertSame($editor->id, Upload::where('kind', 'video')->sole()->user_id);
    }

    public function test_files_that_are_not_videos_are_rejected_on_the_server(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->start($owner, $project, 'x', 'application/pdf')
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'Please choose an MP4, MOV or WebM video.');

        // A renamed file that only claims to be a video.
        $this->uploadVideo($owner, $project, str_repeat('<?php echo 1; ?>', 200))
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'That file is not an MP4, MOV or WebM video.');

        $this->assertSame(0, ProjectMedia::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_videos_without_a_readable_length_are_rejected(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::webm(null), 'video/webm')
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'We couldn’t read this video’s length. Please export it as MP4 (H.264) and try again.');

        $this->assertSame(0, ProjectMedia::count());
    }

    public function test_ffprobe_reads_lengths_the_built_in_reader_cannot(): void
    {
        config(['demoverse.videos.ffmpeg.ffprobe' => '/usr/bin/ffprobe']);
        Process::fake(['*' => Process::result(output: "12.480000\n")]);
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::webm(null), 'video/webm')->assertCreated();

        $this->assertSame(13, ProjectMedia::sole()->duration_seconds);
    }

    public function test_new_videos_are_queued_for_conversion_only_when_ffmpeg_is_configured(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::webm(12.5), 'video/webm')->assertCreated();
        Queue::assertNothingPushed();

        config(['demoverse.videos.ffmpeg.binary' => '/usr/bin/ffmpeg']);
        $this->uploadVideo($owner, $project, FakeVideo::webm(12.5), 'video/webm')->assertCreated();

        Queue::assertPushed(ProcessProjectVideo::class, fn (ProcessProjectVideo $job) => $job->mediaId === ProjectMedia::latest('id')->value('id'));
    }

    public function test_an_out_of_order_chunk_returns_the_offset_to_resume_from(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $bytes = FakeVideo::mp4(30, padBytes: 3000);
        $id = $this->start($owner, $project, $bytes)->json('id');

        $this->sendChunk($owner, $project, $id, 0, substr($bytes, 0, 1000))->assertOk()->assertJsonPath('received', 1000);

        // A retried chunk (already saved) and a skipped one are both refused with the right offset.
        $this->sendChunk($owner, $project, $id, 0, substr($bytes, 0, 1000))->assertConflict()->assertJsonPath('expected_offset', 1000);
        $this->sendChunk($owner, $project, $id, 2000, substr($bytes, 2000, 1000))->assertConflict()->assertJsonPath('expected_offset', 1000);

        $this->sendChunk($owner, $project, $id, 1000, substr($bytes, 1000))->assertOk()->assertJsonPath('received', strlen($bytes));
        $this->complete($owner, $project, $id)->assertCreated();

        $this->assertSame($bytes, Storage::disk('public')->get(ProjectMedia::sole()->path));
    }

    public function test_an_unfinished_upload_cannot_be_completed(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $bytes = FakeVideo::mp4(30);
        $id = $this->start($owner, $project, $bytes)->json('id');
        $this->sendChunk($owner, $project, $id, 0, substr($bytes, 0, 500))->assertOk();

        $this->complete($owner, $project, $id)
            ->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'The video did not finish uploading. Please try again.');
    }

    public function test_upload_sessions_belong_to_the_person_and_project_that_started_them(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $otherProject = Project::factory()->create(['user_id' => $owner->id]);
        $stranger = User::factory()->create();
        $bytes = FakeVideo::mp4(30);
        $id = $this->start($owner, $project, $bytes)->json('id');

        $this->sendChunk($stranger, $project, $id, 0, $bytes)->assertForbidden();
        $this->sendChunk($owner, $otherProject, $id, 0, $bytes)->assertNotFound();
        $this->start($stranger, $project, $bytes)->assertForbidden();
    }

    public function test_canceling_discards_the_partial_file(): void
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $bytes = FakeVideo::mp4(30);
        $id = $this->start($owner, $project, $bytes)->json('id');
        $this->sendChunk($owner, $project, $id, 0, substr($bytes, 0, 500))->assertOk();

        $this->actingAs($owner)->deleteJson(route('projects.videos.cancel', [$project, $id]))->assertOk();

        $this->assertSame([], Storage::disk('local')->allFiles('video-chunks'));
        $this->sendChunk($owner, $project, $id, 500, substr($bytes, 500))->assertNotFound();
    }

    public function test_videos_are_stored_on_the_configured_cloud_disk(): void
    {
        Storage::fake('r2');
        config(['demoverse.uploads.disk' => 'r2']);
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->uploadVideo($owner, $project, FakeVideo::mp4(30))->assertCreated();

        $video = ProjectMedia::sole();
        $this->assertSame('r2', $video->disk);
        Storage::disk('r2')->assertExists($video->path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_media_keeps_working_after_the_upload_disk_changes(): void
    {
        $project = Project::factory()->published()->create();
        $local = ProjectMedia::factory()->create(['project_id' => $project->id, 'disk' => 'public']);
        config(['demoverse.uploads.disk' => 'r2']);
        Storage::fake('r2');

        $this->assertSame(Storage::disk('public')->url($local->path), $local->fresh()->url());
    }
}
