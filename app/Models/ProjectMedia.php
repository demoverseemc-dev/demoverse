<?php

namespace App\Models;

use App\Enums\MediaType;
use App\Support\Media;
use Database\Factories\ProjectMediaFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One photo or video in a project's gallery, in the owner's chosen order.
 *
 * Rows are only written by App\Services\ProjectMediaService (plan limits are checked there under a lock).
 * The file's own disk is stored per row so galleries keep working after switching DEMOVERSE_UPLOADS_DISK.
 */
class ProjectMedia extends Model
{
    /** @use HasFactory<ProjectMediaFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MediaType::class,
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'duration_seconds' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  Builder<ProjectMedia>  $query
     */
    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('position')->orderBy('id');
    }

    public function isVideo(): bool
    {
        return $this->type === MediaType::Video;
    }

    public function url(): ?string
    {
        return Media::url($this->path, $this->disk);
    }

    public function thumbnailUrl(): ?string
    {
        return $this->isVideo() ? Media::url($this->thumbnail_path, $this->disk) : $this->url();
    }

    /**
     * "2:05" style duration for videos.
     */
    public function formattedDuration(): ?string
    {
        if ($this->duration_seconds === null) {
            return null;
        }

        $minutes = intdiv($this->duration_seconds, 60);
        $seconds = $this->duration_seconds % 60;

        return $minutes.':'.str_pad((string) $seconds, 2, '0', STR_PAD_LEFT);
    }

    /**
     * The shape the gallery editor and viewer use in the browser.
     *
     * @return array{id: int, type: string, url: string|null, thumbnail_url: string|null, caption: string|null, alt: string, duration: string|null, width: int|null, height: int|null}
     */
    public function toClientArray(string $projectTitle): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'url' => $this->url(),
            'thumbnail_url' => $this->thumbnailUrl(),
            'caption' => $this->caption,
            'alt' => $this->altText($projectTitle),
            'duration' => $this->formattedDuration(),
            'width' => $this->width,
            'height' => $this->height,
        ];
    }

    /**
     * Text alternative for the image (the caption, or a generic description).
     */
    public function altText(string $projectTitle): string
    {
        return filled($this->caption) ? (string) $this->caption : ($this->isVideo() ? "Video from {$projectTitle}" : "Image from {$projectTitle}");
    }
}
