<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Delivered = 'delivered';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Awaiting farmer',
            self::Confirmed => 'Confirmed',
            self::Delivered => 'Delivered',
            self::Rejected => 'Rejected',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Statuses where stock is still reserved for the order.
     *
     * @return list<string>
     */
    public static function stockHoldingValues(): array
    {
        return [self::Pending->value, self::Confirmed->value, self::Delivered->value];
    }
}
