<?php

namespace App\Enums;

/**
 * All possible appointment statuses, defined once instead of using raw strings.
 */
enum AppointmentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    /**
     * Statuses that still reserve the doctor's time slot.
     * Cancelled and no-show appointments free the slot.
     *
     * @return array<int, self>
     */
    public static function slotOccupying(): array
    {
        return [self::Pending, self::Confirmed, self::Arrived, self::Completed];
    }

    /**
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Arrived, self::Cancelled, self::NoShow],
            self::Arrived => [self::Completed],
            default => [], // completed, cancelled, no_show are terminal
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }
}
