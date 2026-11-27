<?php

declare(strict_types=1);

namespace Lidio\Support;

/**
 * Money helpers. Amounts are compared in minor units (kuruş/cents) to avoid float errors.
 */
final class Amount
{
    private function __construct()
    {
    }

    /**
     * @param float|int|string $amount
     */
    public static function toMinorUnits($amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * @param float|int|string $a
     * @param float|int|string $b
     */
    public static function equals($a, $b): bool
    {
        return self::toMinorUnits($a) === self::toMinorUnits($b);
    }

    /**
     * True when the amount has at most two decimal places (Lidio's limit).
     *
     * @param float|int|string $amount
     */
    public static function hasValidPrecision($amount): bool
    {
        $value = (float) $amount;

        return abs($value * 100 - round($value * 100)) < 1e-6;
    }
}
