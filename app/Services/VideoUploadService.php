<?php

namespace App\Services;

use App\Exceptions\PlanLimitExceeded;
use App\Jobs\ProcessProjectVideo;
use App\Models\Project;
use App\Models\ProjectMedia;
use App\Models\User;
use App\Support\Entitlements;
use App\Support\FFmpeg;
use App\Support\VideoProbe;
use Closure;
use finfo;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Chunked, resumable video uploads for project galleries.
 *
 * 1. start()    — checks the declared size against the plan and storage, opens an upload session.
 * 2. append()   — receives the file in order, chunk by chunk (each request stays under chunk_bytes).
 * 3. complete() — sniffs the real file type, reads the real duration from the file, checks the plan's
 *                 length and size limits, moves the file to the uploads disk (local or R2) and adds it to
 *                 the gallery. Nothing the browser reports (type, length) is trusted. When FFmpeg is
 *                 configured, ProcessProjectVideo then converts it to H.264 MP4 on the queue.
 *
 * The plan limits are the project owner's (like the photo limit); the storage used is the uploader's.
 */
class VideoUploadService
{
    public function __construct(private UploadService $uploads, private ProjectMediaService $media, private FFmpeg $ffmpeg) {}

    /**
     * @return array{id: string, chunk_bytes: int, received: int}
     *
     * @throws PlanLimitExceeded
     */
    public function start(Project $project, User $uploader, string $name, int $size, string $declaredMime): array
    {
        if (! array_key_exists($declaredMime, $this->types())) {
            throw ValidationException::withMessages(['file' => 'Please choose an MP4, MOV or WebM video.']);
        }

        $this->ensureSizeAllowed($project, $uploader, $size);

        $entitlements = Entitlements::for($uploader);
        if ($size > $entitlements->storageRemaining()) {
            throw new PlanLimitExceeded('storage', $this->uploads->quotaMessage($entitlements, $size), 'file', $uploader);
        }

        $id = Str::uuid()->toString();
        $this->disk()->put($this->tempPath($id), '');

        Cache::put($this->key($id), [
            'user_id' => $uploader->id,
            'project_id' => $project->id,
            'name' => Str::limit($name, 180, ''),
            'size' => $size,
            'received' => 0,
        ], now()->addHours((int) config('demoverse.videos.session_hours', 6)));

        return ['id' => $id, 'chunk_bytes' => $this->chunkBytes(), 'received' => 0];
    }

    /**
     * Append the next chunk. $offset must equal the bytes received so far (so a retried chunk is never
     * written twice); the expected offset is returned with a 409 otherwise, so the browser can resume.
     *
     * @return array{received: int, size: int}
     */
    public function append(Project $project, User $uploader, string $id, int $offset, string $bytes): array
    {
        return $this->lockedSession($id, function () use ($project, $uploader, $id, $offset, $bytes) {
            $session = $this->session($project, $uploader, $id);
            $length = strlen($bytes);

            if ($offset !== $session['received']) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Upload out of order. Resuming from the last saved byte.',
                    'expected_offset' => $session['received'],
                ], 409));
            }

            if ($length === 0 || $length > $this->chunkBytes() || $session['size'] < $session['received'] + $length) {
                throw ValidationException::withMessages(['file' => 'That part of the video was the wrong size. Please try the upload again.']);
            }

            $handle = fopen($this->disk()->path($this->tempPath($id)), 'ab');
            abort_if($handle === false, 500, 'The upload could not be saved. Please try again.');
            fwrite($handle, $bytes);
            fclose($handle);

            $session['received'] += $length;
            Cache::put($this->key($id), $session, now()->addHours((int) config('demoverse.videos.session_hours', 6)));

            return ['received' => $session['received'], 'size' => $session['size']];
        });
    }

    /**
     * Check the assembled file and add it to the project's gallery.
     *
     * @throws PlanLimitExceeded
     */
    public function complete(Project $project, User $uploader, string $id, ?string $thumbnailUploadId, ?string $caption): ProjectMedia
    {
        return $this->lockedSession($id, function () use ($project, $uploader, $id, $thumbnailUploadId, $caption) {
            $session = $this->session($project, $uploader, $id);
            $path = $this->disk()->path($this->tempPath($id));

            try {
                if ($session['received'] !== $session['size'] || (int) @filesize($path) !== $session['size']) {
                    throw ValidationException::withMessages(['file' => 'The video did not finish uploading. Please try again.']);
                }

                $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($path);
                $extension = $this->types()[$mime] ?? null;

                if ($extension === null) {
                    throw ValidationException::withMessages(['file' => 'That file is not an MP4, MOV or WebM video.']);
                }

                // The built-in reader handles MP4/MOV/WebM (including browser recordings); ffprobe, when
                // configured, covers anything unusual it can't read.
                $seconds = VideoProbe::duration($path, $mime) ?? $this->ffmpeg->duration($path);

                if ($seconds === null) {
                    throw ValidationException::withMessages(['file' => 'We couldn’t read this video’s length. Please export it as MP4 (H.264) and try again.']);
                }

                $this->ensureSizeAllowed($project, $uploader, $session['size']);
                $this->ensureLengthAllowed($project, $uploader, $seconds);

                $thumbnail = $this->uploads->claim($thumbnailUploadId, 'video_thumbnail', $uploader);
                $video = $this->uploads->storeLocalFile($path, 'video', (string) config('demoverse.videos.dir', 'videos'), $extension, $mime, $uploader, $session['name']);

                $media = $this->media->addVideo($project, $uploader, $video, $thumbnail, (int) ceil($seconds), $caption);

                if ($this->ffmpeg->enabled()) {
                    ProcessProjectVideo::dispatch($media->id);
                }

                return $media;
            } finally {
                $this->discard($id);
            }
        });
    }

    /**
     * Abandon an unfinished upload.
     */
    public function cancel(Project $project, User $uploader, string $id): void
    {
        $this->session($project, $uploader, $id);
        $this->discard($id);
    }

    /**
     * Delete chunk files of uploads that were never finished.
     */
    public function pruneAbandoned(): int
    {
        $cutoff = now()->subHours((int) config('demoverse.videos.session_hours', 6))->getTimestamp();
        $deleted = 0;

        foreach ($this->disk()->files((string) config('demoverse.videos.temp_dir', 'video-chunks')) as $file) {
            if ($this->disk()->lastModified($file) < $cutoff) {
                $this->disk()->delete($file);
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * @return array{user_id: int, project_id: int, name: string, size: int, received: int}
     */
    private function session(Project $project, User $uploader, string $id): array
    {
        $session = Str::isUuid($id) ? Cache::get($this->key($id)) : null;

        abort_if(
            ! is_array($session) || $session['user_id'] !== $uploader->id || $session['project_id'] !== $project->id,
            404,
            'This upload has expired. Please start it again.',
        );

        return $session;
    }

    private function ensureSizeAllowed(Project $project, User $uploader, int $size): void
    {
        $limits = Entitlements::for($project->owner);
        $max = $limits->videoMaxBytes();

        if ($size <= 0) {
            throw ValidationException::withMessages(['file' => 'That video is empty.']);
        }

        if ($size > $max) {
            $premiumMax = Entitlements::bytes((int) config('premium.plans.premium.video_max_bytes'));
            $message = $limits->isPremium()
                ? 'Videos can be up to '.Entitlements::bytes($max).'. Try exporting a smaller file.'
                : 'Free plan videos can be up to '.Entitlements::bytes($max).". Upgrade to Premium for up to {$premiumMax}.";

            throw new PlanLimitExceeded('video_size', $message, 'file', $uploader);
        }
    }

    private function ensureLengthAllowed(Project $project, User $uploader, float $seconds): void
    {
        $limits = Entitlements::for($project->owner);
        $max = $limits->videoMaxSeconds();

        // A fraction of a second over is allowed (containers often round the last frame up).
        if ($seconds > $max + 0.5) {
            $premiumMax = Entitlements::duration((int) config('premium.plans.premium.video_max_seconds'));
            $message = $limits->isPremium()
                ? 'Videos can be up to '.Entitlements::duration($max).' long.'
                : 'Free plan videos can be up to '.Entitlements::duration($max).". Upgrade to Premium for videos up to {$premiumMax}.";

            throw new PlanLimitExceeded('video_length', $message, 'file', $uploader);
        }
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    private function lockedSession(string $id, Closure $callback): mixed
    {
        try {
            return Cache::lock('video-upload-lock:'.$id, 300)->block(10, $callback);
        } catch (LockTimeoutException) {
            abort(429, 'This upload is busy. Please wait a moment.');
        }
    }

    private function discard(string $id): void
    {
        $this->disk()->delete($this->tempPath($id));
        Cache::forget($this->key($id));
    }

    /** @return array<string, string> */
    private function types(): array
    {
        return (array) config('demoverse.videos.types');
    }

    private function chunkBytes(): int
    {
        return (int) config('demoverse.videos.chunk_bytes', 5 * 1024 * 1024);
    }

    private function key(string $id): string
    {
        return 'video-upload:'.$id;
    }

    private function tempPath(string $id): string
    {
        return config('demoverse.videos.temp_dir', 'video-chunks').'/'.$id.'.part';
    }

    private function disk(): FilesystemAdapter
    {
        return Storage::disk((string) config('demoverse.videos.temp_disk', 'local'));
    }
}
