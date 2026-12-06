<?php

namespace App\Enums;

enum CollaborationStatus: string
{
    use HasOptions;

    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open to collaborators',
            self::Closed => 'Team full',
        };
    }
}
