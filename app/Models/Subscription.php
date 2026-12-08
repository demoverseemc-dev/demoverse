<?php

namespace App\Models;

use App\Enums\BillingInterval;
use App\Enums\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A member's Premium membership (one row per user, renewed in place).
 *
 * Nothing here is mass-assignable from requests: every change goes through App\Services\SubscriptionService,
 * which only acts on verified payments or audited admin actions.
 */
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'interval' => BillingInterval::class,
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'canceled_at' => 'datetime',
            'auto_renew' => 'boolean',
            'last_reminder_days' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<PaymentTransaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }

    /**
     * Whether the paid period is still running (active or canceled-but-not-ended).
     */
    public function isCurrent(): bool
    {
        return in_array($this->status, [SubscriptionStatus::Active, SubscriptionStatus::Canceled], true)
            && $this->expires_at?->isFuture() === true;
    }

    public function daysRemaining(): int
    {
        return $this->isCurrent() ? (int) ceil(now()->diffInHours($this->expires_at) / 24) : 0;
    }
}
