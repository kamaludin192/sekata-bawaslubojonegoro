<?php

namespace App\Infrastructure\Anggaran;

use InvalidArgumentException;

final class MoneyDecimal
{
    public const SCALE = 2;

    public static function normalize(string|int $value): string
    {
        $raw = is_int($value) ? (string) $value : trim($value);

        if ($raw === '' || ! preg_match('/^-?\d+(?:\.\d+)?$/', $raw)) {
            throw new InvalidArgumentException("Nilai nominal [{$raw}] tidak valid.");
        }

        return bcadd($raw, '0', self::SCALE);
    }

    public static function compare(string|int $left, string|int $right): int
    {
        return bccomp(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function sub(string|int $left, string|int $right): string
    {
        return bcsub(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function add(string|int $left, string|int $right): string
    {
        return bcadd(self::normalize($left), self::normalize($right), self::SCALE);
    }

    public static function percentage(string|int $part, string|int $whole): string
    {
        $normalizedWhole = self::normalize($whole);
        if (bccomp($normalizedWhole, '0.00', self::SCALE) <= 0) {
            return '0.00';
        }

        $scaled = bcmul(self::normalize($part), '100', 6);

        return bcdiv($scaled, $normalizedWhole, self::SCALE);
    }
}
