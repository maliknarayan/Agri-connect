<?php

namespace App\Enums;

enum FarmingType: string
{
    case Conventional = 'conventional';
    case Organic = 'organic';
    case Natural = 'natural';
    case Mixed = 'mixed';

    public function label(): string
    {
        return match ($this) {
            self::Conventional => 'Conventional farming',
            self::Organic => 'Organic farming',
            self::Natural => 'Natural farming',
            self::Mixed => 'Mixed farming',
        };
    }
}
