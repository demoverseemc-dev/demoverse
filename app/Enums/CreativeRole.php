<?php

namespace App\Enums;

enum CreativeRole: string
{
    use HasOptions;

    case Animator = 'animator';
    case GameDeveloper = 'game_developer';
    case Illustrator = 'illustrator';
    case TwoDArtist = '2d_artist';
    case ThreeDArtist = '3d_artist';
    case UiUxDesigner = 'ui_ux_designer';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Animator => 'Animator',
            self::GameDeveloper => 'Game Developer',
            self::Illustrator => 'Illustrator',
            self::TwoDArtist => '2D Artist',
            self::ThreeDArtist => '3D Artist',
            self::UiUxDesigner => 'UI/UX Designer',
            self::Other => 'Other',
        };
    }
}
