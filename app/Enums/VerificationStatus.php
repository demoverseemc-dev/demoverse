<?php

namespace App\Enums;

enum VerificationStatus: string
{
    use HasOptions;

    /** Waiting for an admin decision. A member can have only one pending request. */
    case Pending = 'pending';

    /** An admin approved it and verified the account. */
    case Approved = 'approved';

    /** An admin declined it; the member may apply again later. */
    case Rejected = 'rejected';

    /** The member withdrew it before a decision. */
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'In review',
            self::Approved => 'Approved',
            self::Rejected => 'Not approved',
            self::Canceled => 'Withdrawn',
        };
    }

    /**
     * Badge style class for this status.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'badge-warning',
            self::Approved => 'badge-success',
            self::Rejected => 'badge-danger',
            self::Canceled => 'badge-neutral',
        };
    }
}
