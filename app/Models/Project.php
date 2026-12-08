<?php

namespace App\Models;

use App\Enums\CollaborationRequestStatus;
use App\Enums\CollaborationStatus;
use App\Enums\ProjectStage;
use App\Enums\ProjectStatus;
use App\Enums\ProjectVisibility;
use App\Support\Entitlements;
use App\Support\Media;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'title', 'summary', 'description', 'cover_path', 'max_team_size',
    'collaboration_status', 'visibility', 'status', 'stage', 'progress', 'external_links',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'max_team_size' => 4,
        'collaboration_status' => 'open',
        'visibility' => 'public',
        'status' => 'draft',
        'stage' => 'concept',
        'progress' => 0,
        'is_featured' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'collaboration_status' => CollaborationStatus::class,
            'visibility' => ProjectVisibility::class,
            'status' => ProjectStatus::class,
            'stage' => ProjectStage::class,
            'external_links' => 'array',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'pinned_at' => 'datetime',
            'max_team_size' => 'integer',
            'progress' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Project $project) {
            if (blank($project->slug)) {
                $project->slug = static::uniqueSlug($project->title);
            }
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 120, '') ?: 'project';

        do {
            $slug = $base.'-'.Str::lower(Str::random(6));
        } while (static::where('slug', $slug)->exists());

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Gallery photos and videos in display order.
     *
     * @return HasMany<ProjectMedia, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(ProjectMedia::class)->orderBy('position')->orderBy('id');
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('name');
    }

    /**
     * Team members, including the owner (role "owner").
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot(['role', 'title', 'can_edit', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasMany<CollaborationRequest, $this> */
    public function collaborationRequests(): HasMany
    {
        return $this->hasMany(CollaborationRequest::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_projects')->withPivot('created_at');
    }

    /**
     * Published, public projects: what appears in discovery and listings.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeDiscoverable(Builder $query): void
    {
        $query->where('status', ProjectStatus::Published)
            ->where('visibility', ProjectVisibility::Public);
    }

    /**
     * Ids of the owner's pinned, publicly visible projects that their plan currently allows (oldest pin
     * first). Pins beyond the allowance — e.g. after Premium ends — are kept but not shown until renewal.
     *
     * @return array<int, int>
     */
    public static function visiblePinIdsFor(User $owner): array
    {
        $limit = (int) Entitlements::for($owner)->limit('pinned_projects');

        if ($limit <= 0) {
            return [];
        }

        return self::query()
            ->discoverable()
            ->where('projects.user_id', $owner->id)
            ->whereNotNull('pinned_at')
            ->orderBy('pinned_at')
            ->limit($limit)
            ->pluck('projects.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function isPublished(): bool
    {
        return $this->status === ProjectStatus::Published;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }

    public function hasMember(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->isOwnedBy($user) || $this->members()->whereKey($user->id)->exists();
    }

    /**
     * Owner, or a collaborator the owner granted edit rights.
     */
    public function canBeEditedBy(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $this->isOwnedBy($user)
            || $this->members()->whereKey($user->id)->wherePivot('can_edit', true)->exists();
    }

    /**
     * Current team size, owner included. Uses members_count when eager-counted.
     */
    public function teamSize(): int
    {
        return (int) ($this->members_count ?? $this->members()->count());
    }

    public function hasOpenSlots(): bool
    {
        return $this->teamSize() < $this->max_team_size;
    }

    /**
     * Whether new collaboration requests are accepted right now.
     */
    public function isAcceptingRequests(): bool
    {
        return $this->isPublished()
            && $this->collaboration_status === CollaborationStatus::Open
            && $this->hasOpenSlots();
    }

    /**
     * Number of pending collaboration requests.
     */
    public function pendingRequestCount(): int
    {
        return $this->collaborationRequests()->where('status', CollaborationRequestStatus::Pending)->count();
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover_path);
    }

    /**
     * Projects the given user may open: published public/unlisted ones, plus any project they are on the team of.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeViewableBy(Builder $query, ?User $user): void
    {
        $query->where(function (Builder $query) use ($user) {
            $query->where(function (Builder $published) {
                $published->where('status', ProjectStatus::Published)
                    ->where('visibility', '!=', ProjectVisibility::Private);
            });

            if ($user !== null) {
                $query->orWhereHas('members', fn (Builder $members) => $members->whereKey($user->getKey()));
            }
        });
    }

    /**
     * What still has to be filled in before the project can be published (empty when it is ready).
     *
     * @return array<int, string>
     */
    public function publishingIssues(): array
    {
        $issues = [];

        if (blank($this->category_id)) {
            $issues[] = 'Choose a category.';
        }

        if (mb_strlen(trim((string) $this->description)) < 30) {
            $issues[] = 'Write a description of at least 30 characters.';
        }

        if (! $this->skills()->exists()) {
            $issues[] = 'Add at least one skill you are looking for.';
        }

        return $issues;
    }
}
