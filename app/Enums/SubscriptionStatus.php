<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    use HasOptions;

    /** Paid period running; renews only when the member pays again. */
    case Active = 'active';

    /** Member turned renewal off; benefits continue until expires_at. */
    case Canceled = 'canceled';

    /** The paid period ended; the member is on the Free plan. */
    case Expired = 'expired';

    /** An administrator removed Premium before the period ended. */
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::Canceled => 'Canceled — ends at period end',
            self::Expired => 'Expired',
            self::Revoked => 'Revoked',
        };
    }
}
