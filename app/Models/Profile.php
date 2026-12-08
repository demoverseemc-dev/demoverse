<?php

namespace App\Models;

use App\Enums\CollaborationStatus;
use App\Enums\CommissionAvailability;
use App\Enums\CreativeRole as CreativeRoleEnum;
use App\Support\Media;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'creative_role', 'headline', 'bio', 'about', 'avatar_path', 'cover_path', 'location',
    'website_url', 'social_links', 'public_email', 'show_email', 'commission_status',
    'collaboration_status', 'is_public',
])]
class Profile extends Model
{
    /**
     * Supported social platforms.
     *
     * @var array<string, array{label: string, icon: string}>
     */
    public const SOCIAL_PLATFORMS = [
        'artstation' => ['label' => 'ArtStation', 'icon' => 'palette'],
        'x' => ['label' => 'X', 'icon' => 'at-sign'],
        'instagram' => ['label' => 'Instagram', 'icon' => 'camera'],
        'youtube' => ['label' => 'YouTube', 'icon' => 'circle-play'],
        'discord' => ['label' => 'Discord', 'icon' => 'message-circle'],
        'github' => ['label' => 'GitHub', 'icon' => 'code-xml'],
    ];

    /** @var array<string, mixed> */
    protected $attributes = [
        'creative_role' => 'other',
        'show_email' => false,
        'commission_status' => 'closed',
        'collaboration_status' => 'open',
        'is_public' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'creative_role' => CreativeRoleEnum::class,
            'commission_status' => CommissionAvailability::class,
            'collaboration_status' => CollaborationStatus::class,
            'social_links' => 'array',
            'show_email' => 'boolean',
            'is_public' => 'boolean',
            'banner_focus' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * All creative roles of this profile (a profile can have several).
     *
     * @return BelongsToMany<CreativeRole, $this>
     */
    public function creativeRoles(): BelongsToMany
    {
        return $this->belongsToMany(CreativeRole::class)
            ->withTimestamps()
            ->orderBy('creative_roles.sort_order');
    }

    /**
     * Replace the profile's roles. The legacy `creative_role` column keeps the primary (first) role
     * so older code that still reads it stays correct.
     *
     * @param  array<int, int|string>  $roleIds
     */
    public function syncCreativeRoles(array $roleIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $roleIds)));

        $this->creativeRoles()->sync($ids);
        $this->unsetRelation('creativeRoles');

        $primary = CreativeRole::query()->whereKey($ids)->ordered()->value('slug');
        $this->forceFill(['creative_role' => $primary ?? 'other'])->save();
    }

    /**
     * Role names for display: the many-to-many roles, falling back to the legacy single role.
     *
     * @return array<int, string>
     */
    public function roleNames(): array
    {
        $roles = $this->creativeRoles;

        if ($roles->isNotEmpty()) {
            return $roles->pluck('name')->all();
        }

        return $this->creative_role ? [$this->creative_role->label()] : [];
    }

    public function avatarUrl(): ?string
    {
        return Media::url($this->avatar_path);
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover_path);
    }

    /**
     * The Premium animated avatar (GIF/WebP). Only shown while the owner has Premium; see the avatar component.
     */
    public function animatedAvatarUrl(): ?string
    {
        return Media::url($this->avatar_animated_path);
    }

    /**
     * The Premium animated banner (GIF/WebP). Only shown while the owner has Premium.
     */
    public function animatedBannerUrl(): ?string
    {
        return Media::url($this->banner_animated_path);
    }

    /**
     * The contact email that may be shown publicly, or null.
     * The private account email is never exposed; only an explicitly public address.
     */
    public function visibleEmail(): ?string
    {
        return $this->show_email && filled($this->public_email) ? $this->public_email : null;
    }

    /**
     * Configured social links, keyed by platform.
     *
     * @return array<string, string>
     */
    public function socialLinks(): array
    {
        return collect($this->social_links ?? [])
            ->only(array_keys(self::SOCIAL_PLATFORMS))
            ->filter(fn ($url) => filled($url))
            ->all();
    }
}
