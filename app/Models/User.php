<?php

namespace App\Models;

use App\Enums\VerificationType;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'is_demo' => 'boolean',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
            'premium_expires_at' => 'datetime',
            'verification_type' => VerificationType::class,
        ];
    }

    /**
     * Every account always has a profile row and a settings row.
     */
    protected static function booted(): void
    {
        static::created(function (User $user) {
            // Created through the relations so user_id is set even though it is not mass-assignable.
            $user->profile()->firstOrCreate();
            $user->settings()->firstOrCreate();
        });
    }

    /**
     * Use the username in route model binding ({user:username} is also used explicitly).
     */
    public function getRouteKeyName(): string
    {
        return 'username';
    }

    /** @return HasOne<Profile, $this> */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class)->withDefault();
    }

    /** @return HasOne<UserSetting, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class)->withDefault();
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->orderBy('name');
    }

    /** @return HasOne<Subscription, $this> */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class);
    }

    /** @return HasMany<PaymentTransaction, $this> */
    public function paymentTransactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /** @return HasMany<Upload, $this> */
    public function uploads(): HasMany
    {
        return $this->hasMany(Upload::class);
    }

    /** @return HasMany<PortfolioItem, $this> */
    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class);
    }

    /** @return HasMany<Project, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * Projects the user belongs to (including ones they own).
     *
     * @return BelongsToMany<Project, $this>
     */
    public function memberProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_members')
            ->withPivot(['role', 'title', 'can_edit', 'joined_at'])
            ->withTimestamps();
    }

    /** @return HasMany<CommissionOffering, $this> */
    public function commissionOfferings(): HasMany
    {
        return $this->hasMany(CommissionOffering::class);
    }

    /**
     * Users that follow this user.
     *
     * @return BelongsToMany<User, $this>
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')
            ->withPivot('created_at');
    }

    /**
     * Users this user follows.
     *
     * @return BelongsToMany<User, $this>
     */
    public function following(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')
            ->withPivot('created_at');
    }

    /** @return BelongsToMany<Project, $this> */
    public function savedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'saved_projects')
            ->withPivot('created_at')
            ->orderByPivot('created_at', 'desc');
    }

    /**
     * Conversations the user currently belongs to (left or removed group memberships are excluded).
     *
     * @return BelongsToMany<Conversation, $this>
     */
    public function conversations(): BelongsToMany
    {
        return $this->belongsToMany(Conversation::class, 'conversation_participants')
            ->withPivot('last_read_at', 'role', 'joined_at', 'left_at')
            ->wherePivotNull('left_at')
            ->withTimestamps();
    }

    /** @return HasMany<ActivityEvent, $this> */
    public function activityEvents(): HasMany
    {
        return $this->hasMany(ActivityEvent::class);
    }

    /**
     * Only accounts with a public profile appear in discovery.
     *
     * @param  Builder<User>  $query
     */
    public function scopeDiscoverable(Builder $query): void
    {
        $query->whereNotNull('email_verified_at')
            ->whereHas('profile', fn (Builder $profile) => $profile->where('is_public', true));
    }

    public function isFollowing(User $other): bool
    {
        return $this->following()->whereKey($other->getKey())->exists();
    }

    public function hasSavedProject(Project $project): bool
    {
        return $this->savedProjects()->whereKey($project->getKey())->exists();
    }

    /**
     * The verification badge is only shown for accounts verified by platform staff.
     */
    public function isPlatformVerified(): bool
    {
        return $this->verified_at !== null;
    }

    /**
     * Which badge a verified account shows: blue for creators, gold for organizations. Null when not verified.
     * Accounts verified before types existed are creators.
     */
    public function verificationBadge(): ?VerificationType
    {
        if (! $this->isPlatformVerified()) {
            return null;
        }

        return $this->verification_type ?? VerificationType::Creator;
    }

    /** @return HasMany<VerificationRequest, $this> */
    public function verificationRequests(): HasMany
    {
        return $this->hasMany(VerificationRequest::class);
    }

    /**
     * Premium is active while the paid (or admin-granted) period runs. Read from the denormalized
     * premium_expires_at column so badges need no extra query and access ends on time by itself.
     */
    public function isPremium(): bool
    {
        return $this->premium_expires_at !== null && $this->premium_expires_at->isFuture();
    }

    /**
     * Platform staff with access to the admin area. Set only with `php artisan demoverse:admin`.
     */
    public function isAdmin(): bool
    {
        return (bool) $this->is_admin;
    }

    public function avatarUrl(): ?string
    {
        return $this->profile->avatarUrl();
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = mb_substr($parts[0] ?? '', 0, 1).mb_substr($parts[1] ?? '', 0, 1);

        return mb_strtoupper($initials !== '' ? $initials : mb_substr((string) $this->username, 0, 1));
    }

    /**
     * The URL of the user's public profile.
     */
    public function profileUrl(): string
    {
        return route('artists.show', $this);
    }

    /**
     * Whether this user wants a given kind of notification.
     *
     * @param  'followers'|'collaboration'|'commissions'|'messages'  $kind
     */
    public function wantsNotification(string $kind): bool
    {
        return (bool) $this->settings->{'notify_'.$kind};
    }
}
