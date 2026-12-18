<?php

namespace App\Enums;

enum BuyerType: string
{
    case Household = 'household';
    case Retailer = 'retailer';
    case Wholesaler = 'wholesaler';
    case HotelRestaurant = 'hotel_restaurant';
    case Institution = 'institution';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Household => 'Household / Individual',
            self::Retailer => 'Retailer',
            self::Wholesaler => 'Wholesaler',
            self::HotelRestaurant => 'Hotel / Restaurant',
            self::Institution => 'Institution / Bulk buyer',
            self::Other => 'Other',
        };
    }
}
