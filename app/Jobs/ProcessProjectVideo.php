<?php

namespace App\Jobs;

use App\Models\ProjectMedia;
use App\Models\Upload;
use App\Support\FFmpeg;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Server-side processing of one gallery video with FFmpeg (only runs when FFMPEG_BINARY is set).
 *
 * - Converts it to an H.264/AAC MP4 with faststart. The converted file replaces the original only when the
 *   original isn't already a web-ready MP4, or when the conversion is smaller (compression).
 * - Adds a poster frame when the browser didn't capture one.
 *
 * Safe by design: the original stays untouched until the new file is stored and the database rows (the
 * gallery item and the upload record that counts toward storage) are updated in one transaction. Any
 * failure leaves the video exactly as it was. Deleting the item meanwhile simply discards the result.
 */
class ProcessProjectVideo implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout;

    public int $uniqueFor = 3600;

    public function __construct(public int $mediaId)
    {
        $this->timeout = max(60, (int) config('demoverse.videos.ffmpeg.timeout', 1800) * 2 + 120);
    }

    public function uniqueId(): string
    {
        return (string) $this->mediaId;
    }

    public function handle(FFmpeg $ffmpeg): void
    {
        $media = ProjectMedia::find($this->mediaId);

        if (! $ffmpeg->enabled() || $media === null || ! $media->isVideo()) {
            return;
        }

        $disk = Storage::disk($media->disk);

        if (! $disk->exists($media->path)) {
            return;
        }

        $work = storage_path('app/private/video-processing/'.Str::uuid());
        File::ensureDirectoryExists($work);
        $stored = [];

        try {
            $source = $work.'/source.'.(pathinfo($media->path, PATHINFO_EXTENSION) ?: 'video');
            $this->download($disk, $media->path, $source);

            $poster = null;
            if ($media->thumbnail_path === null) {
                $at = min(1.0, max(0.0, ($media->duration_seconds ?? 2) / 2));
                $poster = $ffmpeg->thumbnail($source, $work.'/poster.jpg', $at) ? $work.'/poster.jpg' : null;
            }

            $converted = null;
            if ($ffmpeg->transcode($source, $work.'/video.mp4') && $this->worthReplacing($ffmpeg, $media, $source, $work.'/video.mp4')) {
                $converted = $work.'/video.mp4';
            }

            if ($converted === null && $poster === null) {
                return;
            }

            $newVideoPath = $converted ? $stored[] = $this->store($disk, $converted, (string) config('demoverse.videos.dir', 'videos'), 'mp4') : null;
            $newPosterPath = $poster ? $stored[] = $this->store($disk, $poster, (string) config('demoverse.uploads.kinds.video_thumbnail.dir', 'videos/thumbnails'), 'jpg') : null;

            $replaced = $this->apply($media, $newVideoPath, $converted, $newPosterPath, $poster);

            if ($replaced === null) {
                $disk->delete($stored);

                return;
            }

            if ($newVideoPath !== null) {
                $disk->delete($replaced);
            }
        } catch (Throwable $exception) {
            if ($stored !== []) {
                $disk->delete($stored);
            }

            throw $exception;
        } finally {
            File::deleteDirectory($work);
        }
    }

    /**
     * A converted file replaces the original when the original isn't a web-ready MP4 (WebM, MOV, HEVC, ...)
     * or when the conversion is smaller.
     */
    private function worthReplacing(FFmpeg $ffmpeg, ProjectMedia $media, string $source, string $converted): bool
    {
        if ($media->mime !== 'video/mp4' || filesize($converted) < filesize($source)) {
            return true;
        }

        $codec = $ffmpeg->videoCodec($source);

        return $codec !== null && $codec !== 'h264';
    }

    /**
     * Point the gallery item (and the upload record that counts toward storage) at the new files.
     * Returns the replaced video path, or null when the item changed or disappeared meanwhile.
     */
    private function apply(ProjectMedia $media, ?string $videoPath, ?string $videoFile, ?string $posterPath, ?string $posterFile): ?string
    {
        return DB::transaction(function () use ($media, $videoPath, $videoFile, $posterPath, $posterFile) {
            $current = ProjectMedia::query()->lockForUpdate()->find($media->id);

            if ($current === null || $current->path !== $media->path || ($posterPath !== null && $current->thumbnail_path !== null)) {
                return null;
            }

            $oldPath = $current->path;
            $videoUpload = Upload::query()->where('path', $oldPath)->first();
            $videoBytes = $videoFile !== null ? (int) filesize($videoFile) : (int) ($videoUpload->size ?? $current->size);
            $posterBytes = 0;

            if ($videoPath !== null) {
                Upload::query()->where('path', $oldPath)->update(['path' => $videoPath, 'mime' => 'video/mp4', 'size' => $videoBytes]);
                $current->forceFill(['path' => $videoPath, 'mime' => 'video/mp4']);
            }

            if ($posterPath !== null) {
                $dimensions = @getimagesize((string) $posterFile) ?: [null, null];
                $posterBytes = (int) filesize((string) $posterFile);
                $ownerId = $current->user_id ?? $current->project()->value('user_id');

                Upload::create([
                    'user_id' => $ownerId,
                    'kind' => 'video_thumbnail',
                    'disk' => $current->disk,
                    'path' => $posterPath,
                    'original_name' => 'poster.jpg',
                    'mime' => 'image/jpeg',
                    'size' => $posterBytes,
                    'width' => $dimensions[0],
                    'height' => $dimensions[1],
                    'attached_at' => now(),
                ]);

                $current->forceFill([
                    'thumbnail_path' => $posterPath,
                    'width' => $current->width ?? $dimensions[0],
                    'height' => $current->height ?? $dimensions[1],
                ]);
            } elseif ($current->thumbnail_path !== null) {
                $posterBytes = (int) Upload::query()->where('path', $current->thumbnail_path)->value('size');
            }

            $current->forceFill(['size' => $videoBytes + $posterBytes])->save();

            return $oldPath;
        });
    }

    private function download(Filesystem $disk, string $path, string $target): void
    {
        $in = $disk->readStream($path);
        $out = fopen($target, 'wb');

        try {
            if (! is_resource($in) || $out === false || stream_copy_to_stream($in, $out) === false) {
                throw new RuntimeException("Could not copy {$path} for processing.");
            }
        } finally {
            is_resource($in) && fclose($in);
            is_resource($out) && fclose($out);
        }
    }

    private function store(Filesystem $disk, string $file, string $directory, string $extension): string
    {
        $path = $directory.'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;
        $stream = fopen($file, 'rb');

        try {
            if ($stream === false || ! $disk->writeStream($path, $stream)) {
                throw new RuntimeException('Could not store the processed video.');
            }
        } finally {
            is_resource($stream) && fclose($stream);
        }

        return $path;
    }
}
