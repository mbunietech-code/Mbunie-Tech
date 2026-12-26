<?php

namespace App\Support;

use InvalidArgumentException;

/** Money is stored as integer minor units; no floating point is involved. */
class Money
{
    public const PATTERN = '/^\d{1,13}(\.\d{1,2})?$/';

    public static function toMinor(string $amount): int
    {
        if (! preg_match(self::PATTERN, $amount)) {
            throw new InvalidArgumentException('Invalid amount.');
        }

        [$whole, $fraction] = array_pad(explode('.', $amount), 2, '');

        return ((int) $whole) * 100 + (int) str_pad($fraction, 2, '0');
    }

    public static function toDecimal(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function format(int $minor, ?string $currency = null): string
    {
        $grouped = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', (string) intdiv($minor, 100));

        return trim(($currency ?? '').' '.$grouped.'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT));
    }
}
