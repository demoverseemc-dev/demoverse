<?php

namespace App\Enums;

enum VerificationType: string
{
    use HasOptions;

    /** An individual artist or creator: blue badge. */
    case Creator = 'creator';

    /** A studio, school, company or other organization: gold badge. */
    case Organization = 'organization';

    public function label(): string
    {
        return match ($this) {
            self::Creator => 'Creator',
            self::Organization => 'Organization',
        };
    }

    public function badgeLabel(): string
    {
        return match ($this) {
            self::Creator => 'Verified creator',
            self::Organization => 'Verified organization',
        };
    }
}
