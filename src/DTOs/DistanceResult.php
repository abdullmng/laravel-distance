<?php

namespace Abdullmng\Distance\DTOs;

use Abdullmng\Distance\Support\UnitConverter;

class DistanceResult
{
    public function __construct(
        public readonly Coordinate $from,
        public readonly Coordinate $to,
        public readonly float $distance,
        public readonly string $unit
    ) {}

    /**
     * Get distance in kilometers.
     */
    public function inKilometers(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'kilometers');
    }

    /**
     * Get distance in miles.
     */
    public function inMiles(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'miles');
    }

    /**
     * Get distance in meters.
     */
    public function inMeters(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'meters');
    }

    /**
     * Get distance in feet.
     */
    public function inFeet(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'feet');
    }

    /**
     * Convert to array.
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toArray(),
            'to' => $this->to->toArray(),
            'distance' => $this->distance,
            'unit' => $this->unit,
            'conversions' => [
                'kilometers' => round($this->inKilometers(), 2),
                'miles' => round($this->inMiles(), 2),
                'meters' => round($this->inMeters(), 2),
                'feet' => round($this->inFeet(), 2),
            ],
        ];
    }
}
