<?php

namespace App\Support;

/**
 * CSV helpers that neutralise spreadsheet formula injection
 * (cells starting with =, +, -, @, tab or carriage return).
 */
final class CsvSafe
{
    public static function cell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $value = (string) $value;
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /** @param iterable<array<int|string,mixed>> $rows */
    public static function build(array $header, iterable $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, array_map([self::class, 'cell'], $header), escape: '');
        foreach ($rows as $row) {
            fputcsv($fh, array_map([self::class, 'cell'], array_values($row)), escape: '');
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }
}
