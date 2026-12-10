<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Copies user files from one disk to another with the same paths, e.g. public → r2 (artwork, avatars,
 * videos) and local → r2_private (message images, group avatars). Source files are never deleted or
 * changed, and files that already exist on the target with the same size are skipped, so it can be re-run.
 */
#[Signature('demoverse:copy-storage
    {from : Source disk, e.g. public or local}
    {to : Target disk, e.g. r2 or r2_private}
    {--dry-run : Only list what would be copied}
    {--update-records : After a complete copy, point upload / gallery / attachment records at the target disk}
    {--force : Skip the confirmation for --update-records}')]
#[Description('Copy uploaded files between storage disks (e.g. to Cloudflare R2) without deleting anything')]
class CopyStorage extends Command
{
    /**
     * Tables whose rows record the disk their file lives on.
     *
     * @var list<string>
     */
    private const DISK_COLUMNS = ['uploads', 'project_media', 'message_attachments'];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $fromName = (string) $this->argument('from');
        $toName = (string) $this->argument('to');

        foreach ([$fromName, $toName] as $disk) {
            if (! is_array(config("filesystems.disks.{$disk}"))) {
                $this->error("Unknown disk \"{$disk}\" (see config/filesystems.php).");

                return self::FAILURE;
            }
        }

        if ($fromName === $toName) {
            $this->error('The source and target disks are the same.');

            return self::FAILURE;
        }

        $from = Storage::disk($fromName);
        $to = Storage::disk($toName);
        $copied = $skipped = $bytes = 0;
        $failed = [];

        foreach ($this->files($from) as $path) {
            $size = $from->size($path);

            if ($to->exists($path) && $to->size($path) === $size) {
                $skipped++;

                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("would copy {$path}");
                $copied++;
                $bytes += $size;

                continue;
            }

            try {
                $stream = $from->readStream($path);

                if (! is_resource($stream) || ! $to->writeStream($path, $stream)) {
                    throw new RuntimeException('write failed');
                }

                if (is_resource($stream)) {
                    fclose($stream);
                }

                $copied++;
                $bytes += $size;
            } catch (Throwable $exception) {
                $failed[] = $path;
                $this->components->error("{$path}: {$exception->getMessage()}");
            }
        }

        $verb = $this->option('dry-run') ? 'would be copied' : 'copied';
        $this->components->info(sprintf('%d file(s) %s (%s MB), %d already present, %d failed.', $copied, $verb, number_format($bytes / 1048576, 1), $skipped, count($failed)));

        if ($failed !== []) {
            $this->line('Nothing was deleted. Run the command again to retry the failed files.');

            return self::FAILURE;
        }

        if ($this->option('update-records') && ! $this->option('dry-run')) {
            return $this->updateRecords($fromName, $toName);
        }

        return self::SUCCESS;
    }

    /**
     * Every file on the disk except temporary work files and dotfiles.
     *
     * @return list<string>
     */
    private function files(Filesystem $disk): array
    {
        $temporary = [(string) config('demoverse.videos.temp_dir', 'video-chunks'), 'video-processing'];

        return collect($disk->allFiles())
            ->reject(fn (string $path) => str_starts_with(basename($path), '.'))
            ->reject(fn (string $path) => in_array(explode('/', $path)[0], $temporary, true))
            ->values()
            ->all();
    }

    private function updateRecords(string $from, string $to): int
    {
        if (! $this->option('force') && ! $this->confirm("Point every record stored on \"{$from}\" at \"{$to}\"? Files stay on \"{$from}\" as a backup.")) {
            $this->line('Records were not changed.');

            return self::SUCCESS;
        }

        foreach (self::DISK_COLUMNS as $table) {
            $updated = DB::table($table)->where('disk', $from)->update(['disk' => $to]);
            $this->components->twoColumnDetail($table, "{$updated} record(s) now on {$to}");
        }

        return self::SUCCESS;
    }
}
