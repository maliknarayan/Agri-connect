<?php

namespace App\Enums;

enum IrrigationType: string
{
    case Drip = 'drip';
    case Sprinkler = 'sprinkler';
    case Rainfed = 'rainfed';
    case Canal = 'canal';
    case Borewell = 'borewell';
    case Other = 'other';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
