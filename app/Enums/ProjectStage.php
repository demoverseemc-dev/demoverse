<?php

namespace App\Enums;

enum ProjectStage: string
{
    use HasOptions;

    case Concept = 'concept';
    case InProduction = 'in_production';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Concept => 'Concept',
            self::InProduction => 'In Production',
            self::Completed => 'Completed',
        };
    }
}
