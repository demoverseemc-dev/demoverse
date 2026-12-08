<?php

namespace App\Models;

use App\Enums\BillingInterval;
use App\Enums\PaymentStatus;
use App\Support\PremiumPricing;
use Database\Factories\PaymentTransactionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One Premium checkout attempt and its outcome. Created when checkout starts (pending); only the PayMongo
 * webhook or a server-side status check against PayMongo can mark it paid.
 */
class PaymentTransaction extends Model
{
    /** @use HasFactory<PaymentTransactionFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $guarded = ['*'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'interval' => BillingInterval::class,
            'amount' => 'integer',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
            'period_starts_at' => 'datetime',
            'period_ends_at' => 'datetime',
        ];
    }

    /**
     * Route binding uses the public reference, so ids are never guessable in URLs.
     */
    public function getRouteKeyName(): string
    {
        return 'payment_reference';
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Subscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function formattedAmount(): string
    {
        return PremiumPricing::format($this->amount);
    }

    public function methodLabel(): string
    {
        return match ($this->payment_method) {
            'gcash' => 'GCash',
            'paymaya' => 'Maya',
            'card' => 'Card',
            'grab_pay' => 'GrabPay',
            'admin' => 'Granted by admin',
            null => '—',
            default => ucfirst(str_replace('_', ' ', $this->payment_method)),
        };
    }
}
