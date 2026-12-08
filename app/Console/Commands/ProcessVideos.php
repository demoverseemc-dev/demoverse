<?php

namespace App\Console\Commands;

use App\Enums\MediaType;
use App\Jobs\ProcessProjectVideo;
use App\Models\ProjectMedia;
use App\Support\FFmpeg;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('demoverse:process-videos
    {--id=* : Only these gallery item ids}
    {--all : Also re-compress videos that are already MP4 with a poster frame}
    {--sync : Process now instead of queueing}
    {--dry-run : Only list what would be processed}')]
#[Description('Convert existing gallery videos to H.264 MP4 and add missing poster frames with FFmpeg (originals are kept if conversion fails)')]
class ProcessVideos extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(FFmpeg $ffmpeg): int
    {
        if (! $ffmpeg->enabled() && ! $this->option('dry-run')) {
            $this->error('FFmpeg is not configured. Set FFMPEG_BINARY (and optionally FFPROBE_BINARY) in .env first.');

            return self::FAILURE;
        }

        $query = ProjectMedia::query()->where('type', MediaType::Video)->orderBy('id');

        if ($ids = array_filter(array_map('intval', (array) $this->option('id')))) {
            $query->whereKey($ids);
        } elseif (! $this->option('all')) {
            $query->where(fn (Builder $needsWork) => $needsWork->where('mime', '!=', 'video/mp4')->orWhereNull('thumbnail_path'));
        }

        $count = 0;

        foreach ($query->lazyById() as $media) {
            $count++;
            $this->line("#{$media->id} {$media->mime} ".($media->thumbnail_path ? 'with poster' : 'no poster')." · {$media->path}");

            if ($this->option('dry-run')) {
                continue;
            }

            $this->option('sync') ? ProcessProjectVideo::dispatchSync($media->id) : ProcessProjectVideo::dispatch($media->id);
        }

        $verb = $this->option('dry-run') ? 'would be processed' : ($this->option('sync') ? 'processed' : 'queued');
        $this->info("{$count} video(s) {$verb}.");

        return self::SUCCESS;
    }
}
