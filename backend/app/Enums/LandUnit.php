<?php

namespace App\Enums;

enum LandUnit: string
{
    case Acre = 'acre';
    case Hectare = 'hectare';
    case Guntha = 'guntha';

    public function label(): string
    {
        return match ($this) {
            self::Acre => 'Acre',
            self::Hectare => 'Hectare',
            self::Guntha => 'Guntha',
        };
    }
}
