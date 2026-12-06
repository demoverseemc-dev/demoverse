<?php

namespace App\Enums;

enum CommissionAvailability: string
{
    use HasOptions;

    case Open = 'open';
    case Waitlist = 'waitlist';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open for commissions',
            self::Waitlist => 'Waitlist',
            self::Closed => 'Closed',
        };
    }
}
