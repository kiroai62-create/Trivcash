<?php

declare(strict_types=1);

namespace App\Domain\Support;

use InvalidArgumentException;

/**
 * Exact decimal helpers built on bcmath.
 *
 * All monetary amounts in TrivCash are integers in paise (1 INR = 100 paise).
 * Points are integers. Ratios and per-point values are decimal strings.
 * These helpers are the only place where non-integer arithmetic happens,
 * so rounding behaviour is explicit and testable.
 */
final class Decimal
{
    public const SCALE = 10;

    public static function assertNumeric(string $value): void
    {
        if (! preg_match('/^-?\d+(\.\d+)?$/', $value)) {
            throw new InvalidArgumentException("Not a decimal number: {$value}");
        }
    }

    public static function mul(string|int $a, string|int $b): string
    {
        return bcmul((string) $a, (string) $b, self::SCALE);
    }

    public static function div(string|int $a, string|int $b): string
    {
        if (bccomp((string) $b, '0', self::SCALE) === 0) {
            throw new InvalidArgumentException('Division by zero');
        }

        return bcdiv((string) $a, (string) $b, self::SCALE);
    }

    public static function add(string|int $a, string|int $b): string
    {
        return bcadd((string) $a, (string) $b, self::SCALE);
    }

    public static function sub(string|int $a, string|int $b): string
    {
        return bcsub((string) $a, (string) $b, self::SCALE);
    }

    public static function cmp(string|int $a, string|int $b): int
    {
        return bccomp((string) $a, (string) $b, self::SCALE);
    }

    /** Round half away from zero to the given number of decimal places. */
    public static function round(string|int $value, int $places = 0): string
    {
        $value = (string) $value;
        $offset = '0.'.str_repeat('0', $places).'5';
        $result = str_starts_with($value, '-')
            ? bcsub($value, $offset, $places)
            : bcadd($value, $offset, $places);

        return self::normaliseZero($result);
    }

    /** Round toward negative infinity to an integer. */
    public static function floorInt(string|int $value): int
    {
        $value = (string) $value;
        $truncated = bcadd($value, '0', 0);
        if (str_starts_with($value, '-') && bccomp($truncated, $value, self::SCALE) !== 0) {
            $truncated = bcsub($truncated, '1', 0);
        }

        return (int) $truncated;
    }

    /** Round toward positive infinity to an integer. */
    public static function ceilInt(string|int $value): int
    {
        $value = (string) $value;
        $truncated = bcadd($value, '0', 0);
        if (! str_starts_with($value, '-') && bccomp($truncated, $value, self::SCALE) !== 0) {
            $truncated = bcadd($truncated, '1', 0);
        }

        return (int) $truncated;
    }

    public static function roundInt(string|int $value): int
    {
        return (int) self::round($value, 0);
    }

    private static function normaliseZero(string $value): string
    {
        return preg_match('/^-0(\.0+)?$/', $value) ? ltrim($value, '-') : $value;
    }
}
