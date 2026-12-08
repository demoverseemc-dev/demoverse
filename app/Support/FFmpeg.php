<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/**
 * Thin wrapper around the ffmpeg / ffprobe command-line tools (config: demoverse.videos.ffmpeg).
 *
 * Everything is optional: when FFMPEG_BINARY / FFPROBE_BINARY aren't set, enabled() / canProbe() are false
 * and callers keep the files exactly as uploaded. Commands are run as argument lists (never through a
 * shell), so file names can't inject options or commands.
 */
class FFmpeg
{
    public function enabled(): bool
    {
        return filled($this->config('binary'));
    }

    public function canProbe(): bool
    {
        return filled($this->config('ffprobe'));
    }

    /**
     * Convert any supported video to a web-friendly MP4: H.264 video (yuv420p, at most max_height tall, even
     * dimensions), AAC stereo audio if the source has sound, and the index at the front (faststart) so
     * playback starts before the whole file has downloaded.
     */
    public function transcode(string $input, string $output): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $maxHeight = max(144, (int) $this->config('max_height', 1080));

        return $this->run('transcode', [
            (string) $this->config('binary'), '-nostdin', '-hide_banner', '-loglevel', 'error', '-y',
            '-i', $input,
            '-map', '0:v:0', '-map', '0:a:0?',
            '-c:v', 'libx264', '-preset', (string) $this->config('preset', 'veryfast'), '-crf', (string) (int) $this->config('crf', 23),
            '-pix_fmt', 'yuv420p',
            '-vf', "scale=-2:'trunc(min({$maxHeight},ih)/2)*2'",
            '-c:a', 'aac', '-b:a', (string) $this->config('audio_bitrate', '128k'), '-ac', '2',
            '-movflags', '+faststart',
            '-f', 'mp4', $output,
        ], $output);
    }

    /**
     * Save one frame (JPEG, longest edge at most thumbnail_max_edge) taken $atSeconds into the video.
     */
    public function thumbnail(string $input, string $output, float $atSeconds): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        $edge = max(64, (int) $this->config('thumbnail_max_edge', 1280));

        return $this->run('thumbnail', [
            (string) $this->config('binary'), '-nostdin', '-hide_banner', '-loglevel', 'error', '-y',
            '-ss', sprintf('%.2F', max(0, $atSeconds)),
            '-i', $input,
            '-frames:v', '1',
            '-vf', "scale='min({$edge},iw)':'min({$edge},ih)':force_original_aspect_ratio=decrease",
            '-q:v', '3',
            $output,
        ], $output);
    }

    /**
     * Length in seconds according to ffprobe, or null when it isn't configured or can't tell.
     */
    public function duration(string $path): ?float
    {
        $value = $this->probe(['-show_entries', 'format=duration', $path]);

        return is_numeric($value) && (float) $value > 0 ? (float) $value : null;
    }

    /**
     * Codec of the first video stream ("h264", "hevc", "vp9", ...), or null when unknown.
     */
    public function videoCodec(string $path): ?string
    {
        $value = $this->probe(['-select_streams', 'v:0', '-show_entries', 'stream=codec_name', $path]);

        return $value !== null && preg_match('/^[a-z0-9_]+$/', $value) ? $value : null;
    }

    /**
     * @param  list<string>  $arguments
     */
    private function probe(array $arguments): ?string
    {
        if (! $this->canProbe()) {
            return null;
        }

        $result = Process::timeout(60)->run([
            (string) $this->config('ffprobe'), '-v', 'error', ...array_slice($arguments, 0, -1),
            '-of', 'default=noprint_wrappers=1:nokey=1', $arguments[array_key_last($arguments)],
        ]);

        if (! $result->successful()) {
            return null;
        }

        $value = strtolower(trim(strtok($result->output(), "\n") ?: ''));

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<string>  $command
     */
    private function run(string $task, array $command, string $output): bool
    {
        $result = Process::timeout(max(30, (int) $this->config('timeout', 1800)))->run($command);

        if ($result->successful() && is_file($output) && filesize($output) > 0) {
            return true;
        }

        Log::warning("FFmpeg {$task} failed", [
            'exit_code' => $result->exitCode(),
            'error' => mb_substr(trim($result->errorOutput()), -500),
        ]);

        if (is_file($output)) {
            @unlink($output);
        }

        return false;
    }

    private function config(string $key, mixed $default = null): mixed
    {
        return config('demoverse.videos.ffmpeg.'.$key, $default);
    }
}
