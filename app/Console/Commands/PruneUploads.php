<?php

namespace App\Console\Commands;

use App\Services\UploadService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demoverse:prune-uploads {--hours=24 : Only delete unattached uploads older than this many hours}')]
#[Description('Delete uploaded images that were never attached to a profile, project, artwork or commission')]
class PruneUploads extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(UploadService $uploads): int
    {
        $hours = filter_var($this->option('hours'), FILTER_VALIDATE_INT);

        if ($hours === false || $hours < 0) {
            $this->error('The --hours option must be a whole number of 0 or more.');

            return self::FAILURE;
        }

        $deleted = $uploads->pruneUnattached($hours);
        $this->info("Deleted {$deleted} unattached upload(s) older than {$hours} hour(s).");

        return self::SUCCESS;
    }
}
