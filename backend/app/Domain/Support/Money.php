<?php

declare(strict_types=1);

namespace App\Domain\Support;

/**
 * Formatting and parsing for INR amounts held as integer paise.
 */
final class Money
{
    /** Parse a user-entered rupee string such as "1,499.50" into paise. Returns null if invalid. */
    public static function parseRupees(string|int|float|null $input): ?int
    {
        if ($input === null) {
            return null;
        }
        $clean = str_replace([',', ' ', '₹'], '', trim((string) $input));
        if (! preg_match('/^\d{1,11}(\.\d{1,2})?$/', $clean)) {
            return null;
        }

        return (int) bcmul($clean, '100', 0);
    }

    public static function toRupeeString(int $paise): string
    {
        $negative = $paise < 0;
        $paise = abs($paise);
        $rupees = intdiv($paise, 100);
        $fraction = str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);

        return ($negative ? '-' : '').$rupees.'.'.$fraction;
    }

    /** Format using Indian digit grouping, e.g. 123456789 paise => ₹12,34,567.89 */
    public static function format(?int $paise, bool $showPaise = true): string
    {
        if ($paise === null) {
            return '—';
        }
        $negative = $paise < 0;
        $paise = abs($paise);
        $rupees = (string) intdiv($paise, 100);
        $fraction = str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);

        if (strlen($rupees) > 3) {
            $last3 = substr($rupees, -3);
            $rest = substr($rupees, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $rupees = $rest.','.$last3;
        }

        $out = '₹'.$rupees.($showPaise || $fraction !== '00' ? '.'.$fraction : '');

        return $negative ? '-'.$out : $out;
    }

    /** amount * basisPoints / 10000, truncated toward zero (conservative for benefits). */
    public static function applyBpsFloor(int $paise, int $bps): int
    {
        return intdiv($paise * $bps, 10000);
    }

    public static function formatPoints(?int $points): string
    {
        if ($points === null) {
            return '—';
        }

        return number_format($points, 0, '.', ',');
    }
}
