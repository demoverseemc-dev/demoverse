<?php

namespace Tests\Feature\Premium;

use App\Jobs\ProcessProjectVideo;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\Upload;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VideoProcessingTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config([
            'demoverse.videos.ffmpeg.binary' => '/usr/bin/ffmpeg',
            'demoverse.videos.ffmpeg.ffprobe' => '/usr/bin/ffprobe',
        ]);
    }

    /**
     * Stand-in for ffmpeg / ffprobe: writes $convertedBytes (conversion) or a tiny image (poster frame) to the
     * output path the real tool would write, and reports $codec to ffprobe.
     */
    private function fakeTools(string $convertedBytes = 'converted', string $codec = 'vp9', bool $fails = false): void
    {
        Process::fake(function (PendingProcess $process) use ($convertedBytes, $codec, $fails) {
            $command = (array) $process->command;

            if ($command[0] === '/usr/bin/ffprobe') {
                return Process::result(output: $codec."\n");
            }

            if ($fails) {
                return Process::result(errorOutput: 'Invalid data found when processing input', exitCode: 1);
            }

            $output = end($command);
            file_put_contents($output, str_ends_with($output, '.jpg') ? base64_decode(self::PNG_1X1) : $convertedBytes);

            return Process::result();
        });
    }

    private function storedVideo(string $mime = 'video/webm', string $bytes = 'original video bytes', bool $poster = true): ProjectMedia
    {
        $owner = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $extension = ['video/webm' => 'webm', 'video/mp4' => 'mp4', 'video/quicktime' => 'mov'][$mime];
        $media = ProjectMedia::factory()->for($project)->video(30)->create(['mime' => $mime, 'path' => "videos/2026/12/reel.{$extension}", 'size' => strlen($bytes)]);

        Storage::disk('public')->put($media->path, $bytes);
        Upload::create(['user_id' => $owner->id, 'kind' => 'video', 'disk' => 'public', 'path' => $media->path, 'mime' => $mime, 'size' => strlen($bytes), 'attached_at' => now()]);

        if ($poster) {
            Storage::disk('public')->put($media->thumbnail_path, 'poster');
            Upload::create(['user_id' => $owner->id, 'kind' => 'video_thumbnail', 'disk' => 'public', 'path' => $media->thumbnail_path, 'mime' => 'image/webp', 'size' => 6, 'attached_at' => now()]);
            $media->forceFill(['size' => strlen($bytes) + 6])->save();
        } else {
            $media->forceFill(['thumbnail_path' => null])->save();
        }

        return $media;
    }

    public function test_a_webm_video_is_converted_to_h264_mp4_and_storage_is_recounted(): void
    {
        $this->fakeTools('a smaller or larger h264 mp4');
        $media = $this->storedVideo('video/webm');
        $original = $media->path;

        ProcessProjectVideo::dispatchSync($media->id);

        $media->refresh();
        $this->assertSame('video/mp4', $media->mime);
        $this->assertStringEndsWith('.mp4', $media->path);
        $this->assertSame('a smaller or larger h264 mp4', Storage::disk('public')->get($media->path));
        Storage::disk('public')->assertMissing($original);
        $this->assertSame(strlen('a smaller or larger h264 mp4') + 6, $media->size);

        $upload = Upload::where('kind', 'video')->sole();
        $this->assertSame($media->path, $upload->path);
        $this->assertSame('video/mp4', $upload->mime);
        $this->assertSame(strlen('a smaller or larger h264 mp4'), $upload->size);

        Process::assertRan(fn (PendingProcess $process) => in_array('libx264', (array) $process->command, true)
            && in_array('+faststart', (array) $process->command, true));
    }

    public function test_a_poster_frame_is_added_when_the_browser_did_not_send_one(): void
    {
        $this->fakeTools();
        $media = $this->storedVideo('video/mp4', poster: false);

        ProcessProjectVideo::dispatchSync($media->id);

        $media->refresh();
        $this->assertNotNull($media->thumbnail_path);
        Storage::disk('public')->assertExists($media->thumbnail_path);
        $poster = Upload::where('path', $media->thumbnail_path)->sole();
        $this->assertSame('video_thumbnail', $poster->kind);
        $this->assertSame($media->project->user_id, $poster->user_id);
        $this->assertNotNull($poster->attached_at);
        $this->assertSame(1, $media->width);
    }

    public function test_a_web_ready_mp4_keeps_the_original_when_conversion_would_not_make_it_smaller(): void
    {
        $this->fakeTools('a much larger re-encoded file than the original', codec: 'h264');
        $media = $this->storedVideo('video/mp4', 'small h264');
        $before = $media->only(['path', 'mime', 'size', 'thumbnail_path']);

        ProcessProjectVideo::dispatchSync($media->id);

        $this->assertSame($before, $media->refresh()->only(['path', 'mime', 'size', 'thumbnail_path']));
        $this->assertSame('small h264', Storage::disk('public')->get($media->path));
        $this->assertCount(2, Storage::disk('public')->allFiles());
    }

    public function test_an_hevc_mp4_is_converted_even_when_the_result_is_larger(): void
    {
        $this->fakeTools('a larger but widely playable h264 file', codec: 'hevc');
        $media = $this->storedVideo('video/mp4', 'hevc');

        ProcessProjectVideo::dispatchSync($media->id);

        $this->assertSame('a larger but widely playable h264 file', Storage::disk('public')->get($media->refresh()->path));
    }

    public function test_a_failed_conversion_leaves_the_original_untouched(): void
    {
        $this->fakeTools(fails: true);
        $media = $this->storedVideo('video/webm');
        $before = $media->only(['path', 'mime', 'size', 'thumbnail_path']);

        ProcessProjectVideo::dispatchSync($media->id);

        $this->assertSame($before, $media->refresh()->only(['path', 'mime', 'size', 'thumbnail_path']));
        $this->assertSame('original video bytes', Storage::disk('public')->get($media->path));
        $this->assertEqualsCanonicalizing(['videos/2026/12/reel.webm', $media->thumbnail_path], Storage::disk('public')->allFiles('videos'));
        $this->assertSame($media->path, Upload::where('kind', 'video')->value('path'));
    }

    public function test_nothing_runs_without_ffmpeg_configured(): void
    {
        config(['demoverse.videos.ffmpeg.binary' => null]);
        $this->fakeTools();
        $media = $this->storedVideo('video/webm');

        ProcessProjectVideo::dispatchSync($media->id);

        Process::assertNothingRan();
        $this->assertSame('video/webm', $media->refresh()->mime);
    }

    public function test_a_video_deleted_before_processing_is_skipped(): void
    {
        $this->fakeTools();
        $media = $this->storedVideo('video/webm');
        $media->delete();

        ProcessProjectVideo::dispatchSync($media->id);

        Process::assertNothingRan();
    }

    public function test_existing_videos_are_only_processed_by_the_command(): void
    {
        Queue::fake();
        $needsWork = $this->storedVideo('video/webm');
        $noPoster = $this->storedVideo('video/mp4', poster: false);
        $ready = $this->storedVideo('video/mp4');

        $this->artisan('demoverse:process-videos', ['--dry-run' => true])
            ->expectsOutputToContain('2 video(s) would be processed.')
            ->assertSuccessful();
        Queue::assertNothingPushed();

        $this->artisan('demoverse:process-videos')->assertSuccessful();

        Queue::assertPushed(ProcessProjectVideo::class, 2);
        Queue::assertPushed(ProcessProjectVideo::class, fn (ProcessProjectVideo $job) => $job->mediaId === $needsWork->id);
        Queue::assertPushed(ProcessProjectVideo::class, fn (ProcessProjectVideo $job) => $job->mediaId === $noPoster->id);
        Queue::assertNotPushed(ProcessProjectVideo::class, fn (ProcessProjectVideo $job) => $job->mediaId === $ready->id);
    }

    public function test_the_command_refuses_to_run_without_ffmpeg(): void
    {
        config(['demoverse.videos.ffmpeg.binary' => null]);
        Queue::fake();
        $this->storedVideo('video/webm');

        $this->artisan('demoverse:process-videos')->assertFailed();

        Queue::assertNothingPushed();
    }
}
