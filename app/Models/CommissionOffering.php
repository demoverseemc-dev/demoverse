<?php

namespace App\Models;

use App\Enums\OfferingStatus;
use App\Support\Media;
use Database\Factories\CommissionOfferingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'category_id', 'title', 'description', 'sample_image_path', 'price_min_cents',
    'price_max_cents', 'currency', 'delivery_days', 'status',
])]
class CommissionOffering extends Model
{
    /** @use HasFactory<CommissionOfferingFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'currency' => 'USD',
        'delivery_days' => 14,
        'status' => 'open',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OfferingStatus::class,
            'price_min_cents' => 'integer',
            'price_max_cents' => 'integer',
            'delivery_days' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CommissionOffering $offering) {
            if (blank($offering->slug)) {
                $base = Str::limit(Str::slug($offering->title), 120, '') ?: 'commission';

                do {
                    $slug = $base.'-'.Str::lower(Str::random(6));
                } while (static::where('slug', $slug)->exists());

                $offering->slug = $slug;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The artist offering the service.
     *
     * @return BelongsTo<User, $this>
     */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<CommissionRequest, $this> */
    public function requests(): HasMany
    {
        return $this->hasMany(CommissionRequest::class);
    }

    /**
     * Offerings shown in the public marketplace (not closed).
     *
     * @param  Builder<CommissionOffering>  $query
     */
    public function scopeListed(Builder $query): void
    {
        $query->whereIn('status', [OfferingStatus::Open, OfferingStatus::Paused]);
    }

    public function isOpen(): bool
    {
        return $this->status === OfferingStatus::Open;
    }

    /**
     * Human-readable indicative price, e.g. "$40 – $120" or "From $40".
     */
    public function priceLabel(): string
    {
        $min = static::formatMoney($this->price_min_cents, $this->currency);

        if ($this->price_max_cents && $this->price_max_cents > $this->price_min_cents) {
            return $min.' – '.static::formatMoney($this->price_max_cents, $this->currency);
        }

        return 'From '.$min;
    }

    /**
     * Format whole-unit money without requiring the intl extension.
     */
    public static function formatMoney(int $cents, string $currency = 'USD'): string
    {
        $symbol = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'PHP' => '₱', 'JPY' => '¥'][$currency] ?? $currency.' ';

        return $symbol.number_format($cents / 100, $cents % 100 === 0 ? 0 : 2);
    }

    public function sampleImageUrl(): ?string
    {
        return Media::url($this->sample_image_path);
    }
}
