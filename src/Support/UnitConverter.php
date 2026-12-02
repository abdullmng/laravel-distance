<?php

namespace Abdullmng\Distance\Support;

class UnitConverter
{
    private const METERS_PER_UNIT = [
        'kilometers' => 1000.0,
        'km' => 1000.0,
        'miles' => 1609.34,
        'mi' => 1609.34,
        'meters' => 1.0,
        'm' => 1.0,
        'feet' => 0.3048,
        'ft' => 0.3048,
    ];

    /**
     * Convert a distance value from one unit to another.
     */
    public static function convert(float $distance, string $fromUnit, string $toUnit): float
    {
        if ($fromUnit === $toUnit) {
            return $distance;
        }

        $fromFactor = self::METERS_PER_UNIT[$fromUnit] ?? null;
        $toFactor = self::METERS_PER_UNIT[$toUnit] ?? null;

        if ($fromFactor === null || $toFactor === null) {
            return $distance;
        }

        return ($distance * $fromFactor) / $toFactor;
    }
}
