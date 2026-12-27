<?php

namespace App\Support;

use App\Models\Booking;
use Carbon\CarbonImmutable;

class BookingSlots
{
    /** @return array<string, array<int, string>> open times per date, in office local time */
    public static function open(): array
    {
        $now = CarbonImmutable::now(config('booking.timezone'));
        $earliest = $now->addHours((int) config('booking.notice_hours'));
        $taken = Booking::whereNotNull('slot_key')->where('slot_key', '>=', $now->format('Y-m-d'))->pluck('slot_key')->flip();
        $days = [];

        for ($i = 0; $i <= (int) config('booking.days_ahead'); $i++) {
            $day = $now->addDays($i);
            if (! in_array($day->dayOfWeekIso, config('booking.weekdays'), true)) {
                continue;
            }
            $times = array_values(array_filter(config('booking.times'), fn (string $time) => ! isset($taken[$day->format('Y-m-d').' '.$time])
                && $day->setTimeFromTimeString($time)->greaterThanOrEqualTo($earliest)));
            if ($times !== []) {
                $days[$day->format('Y-m-d')] = $times;
            }
        }

        return $days;
    }
}
