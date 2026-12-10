<?php

namespace App\Console\Commands;

use App\Services\Payments\PayMongoClient;
use App\Support\FFmpeg;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('demoverse:check-services {--write : Also write, read and delete a small test file on the uploads and private disks}')]
#[Description('Check app settings, the database, mail, the uploads and private disks (local or Cloudflare R2), PayMongo mode, FFmpeg and the queue before deploying. Never prints secrets.')]
class CheckServices extends Command
{
    private bool $failed = false;

    /**
     * Execute the console command.
     */
    public function handle(PayMongoClient $payMongo, FFmpeg $ffmpeg): int
    {
        $this->checkApp();
        $this->checkDatabase();
        $this->checkMail();
        $this->checkUploads();
        $this->checkPrivateDisk();
        $this->checkPayMongo($payMongo);
        $this->checkFFmpeg($ffmpeg);
        $this->checkQueue();

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * In production these are hard requirements; elsewhere they are only shown.
     */
    private function checkApp(): void
    {
        $production = app()->isProduction();
        $this->components->twoColumnDetail('Environment', (string) app()->environment());

        $this->requirement('APP_DEBUG', ! config('app.debug'), 'off', 'on (stack traces would be shown to visitors)', $production);
        $this->requirement('APP_URL', str_starts_with((string) config('app.url'), 'https://'), (string) config('app.url'), config('app.url').' (must be https)', $production);
        $this->requirement('Secure session cookie', (bool) config('session.secure'), 'on', 'off (set SESSION_SECURE_COOKIE=true)', $production);
        $this->status('APP_KEY', filled(config('app.key')), 'set', 'missing (run php artisan key:generate once)');
    }

    private function checkDatabase(): void
    {
        $connection = (string) config('database.default');
        $driver = (string) config("database.connections.{$connection}.driver");
        $this->components->twoColumnDetail('Database', $connection);

        try {
            DB::connection()->select('select 1');
            $this->status('Database connection', true, 'ok');
        } catch (Throwable $exception) {
            $this->status('Database connection', false, '', class_basename($exception).': '.Str::limit($exception->getMessage(), 160));
        }

        $this->requirement('Production database', $driver === 'pgsql', $driver, $driver.' (production is planned on PostgreSQL)', false);

        if ($driver !== 'pgsql') {
            return;
        }

        // PostgreSQL on the same VPS is reached over loopback or a Unix socket, so SSL adds nothing there.
        // A database on another machine must be encrypted in transit.
        $host = (string) config("database.connections.{$connection}.host");
        $sslmode = (string) config("database.connections.{$connection}.sslmode");

        if (in_array($host, ['127.0.0.1', '::1', 'localhost'], true) || str_starts_with($host, '/')) {
            $this->components->twoColumnDetail('PostgreSQL SSL', "not needed (local connection to {$host})");

            return;
        }

        $this->requirement('PostgreSQL SSL', in_array($sslmode, ['require', 'verify-ca', 'verify-full'], true), $sslmode, ($sslmode ?: 'unset')." (use DB_SSLMODE=require for the remote host {$host})", app()->isProduction());
    }

    private function checkMail(): void
    {
        $mailer = (string) config('mail.default');
        $from = (string) config('mail.from.address');
        $production = app()->isProduction();

        $this->requirement('Mail', ! in_array($mailer, ['log', 'array'], true), $mailer, $mailer.' (emails are not delivered)', $production);
        $this->requirement('Mail from address', $from !== '' && ! str_ends_with($from, '@example.com'), $from, ($from ?: 'unset').' (use an address on your verified domain)', $production);

        if ($mailer === 'smtp') {
            $this->status('SMTP host', filled(config('mail.mailers.smtp.host')) && filled(config('mail.mailers.smtp.password')), (string) config('mail.mailers.smtp.host'), 'MAIL_HOST or MAIL_PASSWORD missing');
        }
    }

    private function checkPrivateDisk(): void
    {
        $disk = (string) config('demoverse.messaging.attachments.disk');
        $this->components->twoColumnDetail('Private disk (message images)', $disk);

        if ($disk === 'r2_private') {
            foreach (['key' => 'R2_ACCESS_KEY_ID', 'secret' => 'R2_SECRET_ACCESS_KEY', 'bucket' => 'R2_PRIVATE_BUCKET', 'endpoint' => 'R2_ENDPOINT'] as $key => $env) {
                $this->status($env, filled(config("filesystems.disks.r2_private.{$key}")), 'set', 'missing');
            }

            $this->status('Private bucket differs from public bucket', config('filesystems.disks.r2_private.bucket') !== config('filesystems.disks.r2.bucket'), 'yes', 'no (private images would be publicly reachable)');
        }

        if ($root = $this->localRoot($disk)) {
            $this->checkLocalRoot($root, 'Private folder');

            $public = realpath(public_path()) ?: public_path();
            $resolved = realpath($root) ?: $root;
            $this->status('Private files outside the web root', ! str_starts_with($this->normalize($resolved), $this->normalize($public)), 'yes', "no ({$root} is inside public/ and would be downloadable)");
        }

        if ($this->option('write')) {
            $this->roundTrip($disk, 'Private write / read / delete');
        }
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

        if ($root = $this->localRoot($disk)) {
            $this->checkLocalRoot($root, 'Uploads folder');

            // Public artwork on the server's own disk is served by the web server through public/storage.
            $linked = collect(config('filesystems.links', []))
                ->filter(fn (string $target) => $this->normalize($target) === $this->normalize($root))
                ->keys()
                ->contains(fn (string $link) => file_exists($link));
            $this->requirement('public/storage link', $linked, 'present', 'missing (run php artisan storage:link)', app()->isProduction());
        }

        if ($this->option('write')) {
            $this->roundTrip($disk, 'Write / read / delete');
        }
    }

    /**
     * The root folder of a disk that stores files on this server, or null for cloud disks.
     */
    private function localRoot(string $disk): ?string
    {
        $config = config("filesystems.disks.{$disk}");

        return is_array($config) && ($config['driver'] ?? null) === 'local' ? (string) $config['root'] : null;
    }

    private function checkLocalRoot(string $root, string $label): void
    {
        $this->requirement("{$label} writable", is_dir($root) && is_writable($root), $root, "{$root} (missing or not writable by PHP)", app()->isProduction());

        $free = is_dir($root) ? @disk_free_space($root) : false;

        if ($free !== false) {
            $gigabytes = round($free / 1024 ** 3, 1);
            $this->requirement("{$label} free space", $gigabytes >= 5, "{$gigabytes} GB", "{$gigabytes} GB (less than 5 GB left for uploads)", false);
        }
    }

    private function normalize(string $path): string
    {
        return rtrim(str_replace('\\', '/', $path), '/').'/';
    }

    private function roundTrip(string $disk, string $label): void
    {
        $path = 'healthchecks/'.Str::uuid().'.txt';

        try {
            $storage = Storage::disk($disk);
            $storage->put($path, 'demoverse');
            $readBack = $storage->get($path) === 'demoverse';
            $storage->delete($path);
            $this->status($label, $readBack, 'ok', 'read back different content');
        } catch (Throwable $exception) {
            $this->status($label, false, '', class_basename($exception).': '.Str::limit($exception->getMessage(), 160));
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
        $worker = config('demoverse.queue.work_via_scheduler') ? 'worked by the scheduler each minute' : 'needs a running queue:work';
        $this->components->twoColumnDetail('Queue', $connection === 'sync' ? '<fg=yellow>sync (emails and video processing run during the request)</>' : "{$connection} ({$worker})");
    }

    /**
     * A check that fails the command in production and is only a warning elsewhere.
     */
    private function requirement(string $label, bool $ok, string $good, string $bad, bool $enforced): void
    {
        if ($ok || $enforced) {
            $this->status($label, $ok, $good, $bad);

            return;
        }

        $this->components->twoColumnDetail($label, "<fg=yellow>{$bad}</>");
    }

    private function status(string $label, bool $ok, string $good, string $bad = ''): void
    {
        $this->components->twoColumnDetail($label, $ok ? "<fg=green>{$good}</>" : "<fg=red>{$bad}</>");
        $this->failed = $this->failed || ! $ok;
    }
}
