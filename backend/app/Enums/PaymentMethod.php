<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case PayOnPickup = 'pay_on_pickup';

    public function label(): string
    {
        return match ($this) {
            self::CashOnDelivery => 'Cash on delivery',
            self::PayOnPickup => 'Pay on pickup',
        };
    }
}
