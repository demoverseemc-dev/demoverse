<?php

namespace App\Enums;

enum ThemePreference: string
{
    use HasOptions;

    /** The default for every account. */
    case Light = 'light';

    case Dark = 'dark';

    /** Follow the operating system's light/dark setting. */
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Light => 'Light',
            self::Dark => 'Dark',
            self::System => 'System',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Light => 'sun',
            self::Dark => 'moon',
            self::System => 'monitor',
        };
    }
}
