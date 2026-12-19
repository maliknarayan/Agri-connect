<?php

namespace App\Enums;

enum ProduceUnit: string
{
    case Kg = 'kg';
    case Quintal = 'quintal';
    case Tonne = 'tonne';
    case Dozen = 'dozen';
    case Piece = 'piece';
    case Bunch = 'bunch';
    case Litre = 'litre';
    case Bag = 'bag';

    public function label(): string
    {
        return match ($this) {
            self::Kg => 'Kilogram (kg)',
            self::Quintal => 'Quintal (100 kg)',
            self::Tonne => 'Tonne (1,000 kg)',
            self::Dozen => 'Dozen',
            self::Piece => 'Piece',
            self::Bunch => 'Bunch',
            self::Litre => 'Litre',
            self::Bag => 'Bag',
        };
    }
}
