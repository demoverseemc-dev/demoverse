<?php

namespace App\Console\Commands;

use App\Services\Payments\PayMongoClient;
use App\Support\FFmpeg;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('demoverse:check-services {--write : Also write, read and delete a small test file on the uploads disk}')]
#[Description('Check the uploads disk (local or Cloudflare R2), PayMongo mode, FFmpeg and the queue before deploying. Never prints secrets.')]
class CheckServices extends Command
{
    private bool $failed = false;

    /**
     * Execute the console command.
     */
    public function handle(PayMongoClient $payMongo, FFmpeg $ffmpeg): int
    {
        $this->checkUploads();
        $this->checkPayMongo($payMongo);
        $this->checkFFmpeg($ffmpeg);
        $this->checkQueue();

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function checkUploads(): void
    {
        $disk = (string) config('demoverse.uploads.disk');
        $this->components->twoColumnDetail('Uploads disk', $disk);

        if ($disk === 'r2') {
            foreach (['key' => 'R2_ACCESS_KEY_ID', 'secret' => 'R2_SECRET_ACCESS_KEY', 'bucket' => 'R2_BUCKET', 'endpoint' => 'R2_ENDPOINT', 'url' => 'R2_URL'] as $key => $env) {
                $this->status($env, filled(config("filesystems.disks.r2.{$key}")), 'set', 'missing');
            }
        }

        if (! $this->option('write')) {
            return;
        }

        $path = 'healthchecks/'.Str::uuid().'.txt';

        try {
            $storage = Storage::disk($disk);
            $storage->put($path, 'demoverse');
            $readBack = $storage->get($path) === 'demoverse';
            $storage->delete($path);
            $this->status('Write / read / delete', $readBack, 'ok', 'read back different content');
        } catch (Throwable $exception) {
            $this->status('Write / read / delete', false, '', class_basename($exception).': '.Str::limit($exception->getMessage(), 160));
        }
    }

    private function checkPayMongo(PayMongoClient $payMongo): void
    {
        if (! $payMongo->isConfigured()) {
            $this->components->twoColumnDetail('PayMongo', '<fg=yellow>not configured (checkout shows "coming soon")</>');

            return;
        }

        $live = $payMongo->isLiveKey();
        $allowLive = (bool) config('services.paymongo.allow_live');
        $mode = $live ? 'LIVE key' : 'test key';
        $this->status('PayMongo', ! $live || $allowLive, $mode, $mode.' refused (PAYMONGO_ALLOW_LIVE is false)');
        $this->status('PayMongo live payments', true, $allowLive ? '<fg=yellow>allowed</>' : 'blocked');
        $this->status('PayMongo webhook secret', filled(config('services.paymongo.webhook_secret')), 'set', 'missing (payments won\'t be confirmed)');
    }

    private function checkFFmpeg(FFmpeg $ffmpeg): void
    {
        if (! $ffmpeg->enabled()) {
            $this->components->twoColumnDetail('FFmpeg', '<fg=yellow>off (videos are kept as uploaded)</>');

            return;
        }

        foreach (['FFmpeg' => 'binary', 'ffprobe' => 'ffprobe'] as $label => $key) {
            $binary = config("demoverse.videos.ffmpeg.{$key}");

            if (blank($binary)) {
                $this->components->twoColumnDetail($label, '<fg=yellow>not set</>');

                continue;
            }

            $result = Process::timeout(20)->run([(string) $binary, '-version']);
            $this->status($label, $result->successful(), Str::limit(strtok($result->output(), "\n") ?: '', 60), 'cannot run '.$binary);
        }
    }

    private function checkQueue(): void
    {
        $connection = (string) config('queue.default');
        $this->components->twoColumnDetail('Queue', $connection === 'sync' ? '<fg=yellow>sync (video processing would block uploads)</>' : $connection.' (needs a running queue:work)');
    }

    private function status(string $label, bool $ok, string $good, string $bad = ''): void
    {
        $this->components->twoColumnDetail($label, $ok ? "<fg=green>{$good}</>" : "<fg=red>{$bad}</>");
        $this->failed = $this->failed || ! $ok;
    }
}
