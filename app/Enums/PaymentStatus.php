<?php

namespace App\Enums;

enum PaymentStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Canceled = 'canceled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::Expired => 'Expired',
            self::Canceled => 'Canceled',
            self::Refunded => 'Refunded',
        };
    }

    /** CSS badge modifier used by the payment history tables. */
    public function badge(): string
    {
        return match ($this) {
            self::Paid => 'badge-success',
            self::Pending => 'badge-warning',
            self::Refunded => 'badge-brand',
            default => 'badge-neutral',
        };
    }
}
