<?php

namespace App\Enums;

enum EquipmentBookingStatus: string
{
    case Requested = 'requested';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Requested => 'Awaiting response',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
        };
    }

    /**
     * Statuses that still hold the equipment's dates.
     *
     * @return list<string>
     */
    public static function blockingValues(): array
    {
        return [self::Requested->value, self::Approved->value];
    }
}
