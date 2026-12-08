<?php

namespace App\Enums;

enum MediaType: string
{
    use HasOptions;

    case Image = 'image';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Image => 'Photo',
            self::Video => 'Video',
        };
    }
}
