<?php
/*
 * AI Declaration
 * AI Usage: 30%
 * Reason: I understood the core concepts from the labs. AI was used to
 * help implement them correctly and efficiently.
 */
/**
 * Workshop schedule rules, read from config 'booking':
 * opening hours, slot length, bays (bookings per slot), closed weekdays,
 * how far ahead customers can book, and minimum notice for same-day slots.
 * Used by the customer booking page and the admin schedule.
 */

declare(strict_types=1);

final class Schedule
{
    /** Slot start times for any day, e.g. ['08:00:00', '09:00:00', ...]. */
    public static function slots(): array
    {
        $open = (string) config('booking.open_time', '08:00');
        $close = (string) config('booking.close_time', '17:00');
        $step = max(15, (int) config('booking.slot_minutes', 60));
        $slots = [];
        for ($t = strtotime('2000-01-01 ' . $open); $t < strtotime('2000-01-01 ' . $close); $t += $step * 60) {
            $slots[] = date('H:i:s', $t);
        }
        return $slots;
    }

    public static function bays(): int
    {
        return max(1, (int) config('booking.bays', 1));
    }

    public static function isClosed(DateTimeInterface $day): bool
    {
        return in_array((int) $day->format('N'), array_map('intval', (array) config('booking.closed_days', [])), true);
    }

    public static function maxDaysAhead(): int
    {
        return max(1, (int) config('booking.max_days_ahead', 30));
    }

    /** Earliest bookable moment: now + minimum notice (default 2 hours). */
    public static function earliest(): DateTimeImmutable
    {
        return new DateTimeImmutable('+' . max(0, (int) config('booking.min_notice_minutes', 120)) . ' minutes');
    }

    /** Dates customers may book: today .. today + maxDaysAhead, as DateTimeImmutable. */
    public static function bookableDates(): array
    {
        $today = new DateTimeImmutable('today');
        $dates = [];
        for ($i = 0; $i <= self::maxDaysAhead(); $i++) {
            $dates[] = $today->modify("+{$i} days");
        }
        return $dates;
    }

    /** Is this date + slot one a customer can book (ignoring capacity)? */
    public static function isBookable(string $date, string $slot): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$d || $d->format('Y-m-d') !== $date || self::isClosed($d) || !in_array($slot, self::slots(), true)) {
            return false;
        }
        $today = new DateTimeImmutable('today');
        if ($d < $today || $d > $today->modify('+' . self::maxDaysAhead() . ' days')) {
            return false;
        }
        return new DateTimeImmutable($date . ' ' . $slot) >= self::earliest();
    }

    public static function label(string $slot): string
    {
        return date('g:i a', strtotime('2000-01-01 ' . $slot));
    }
}
