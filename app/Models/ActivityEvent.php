<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A public timeline entry produced by a real user action (see App\Services\ActivityLogger).
 */
#[Fillable(['user_id', 'type', 'subject_type', 'subject_id', 'data', 'is_public', 'created_at'])]
class ActivityEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * Human-readable descriptions per event type.
     *
     * @var array<string, string>
     */
    public const DESCRIPTIONS = [
        'portfolio.created' => 'Uploaded a new artwork',
        'project.published' => 'Published a new project',
        'project.joined' => 'Joined a project team',
        'commission.opened' => 'Opened a new commission offering',
        'user.followed' => 'Started following an artist',
        'profile.joined' => 'Joined the community',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
            'is_public' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<ActivityEvent>  $query
     */
    public function scopePublic(Builder $query): void
    {
        $query->where('is_public', true);
    }

    public function description(): string
    {
        return self::DESCRIPTIONS[$this->type] ?? 'Activity';
    }

    /**
     * Title of the subject (artwork / project / offering / artist) captured at the time of the event.
     */
    public function subjectTitle(): ?string
    {
        return $this->data['title'] ?? null;
    }

    /**
     * Link to the subject as a site-relative path, so it works on whichever host the visitor uses.
     */
    public function subjectUrl(): ?string
    {
        $url = $this->data['url'] ?? null;

        if (! is_string($url) || $url === '') {
            return null;
        }

        if (str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        $path = parse_url($url, PHP_URL_PATH);
        $query = parse_url($url, PHP_URL_QUERY);

        return $path ? $path.($query ? '?'.$query : '') : null;
    }

    public function thumbnailUrl(): ?string
    {
        return $this->data['thumbnail'] ?? null;
    }
}
