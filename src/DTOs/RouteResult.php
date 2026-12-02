<?php

namespace Abdullmng\Distance\DTOs;

use Abdullmng\Distance\Support\UnitConverter;

class RouteResult
{
    public function __construct(
        public readonly Coordinate $from,
        public readonly Coordinate $to,
        public readonly float $distance,
        public readonly string $unit,
        public readonly ?float $duration = null, // in seconds
        public readonly ?array $steps = null,
        public readonly ?string $polyline = null,
        public readonly ?string $summary = null,
        public readonly string $type = 'route' // 'route' vs 'straight'
    ) {
    }

    /**
     * Get distance in kilometers.
     *
     * @return float
     */
    public function inKilometers(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'kilometers');
    }

    /**
     * Get distance in miles.
     *
     * @return float
     */
    public function inMiles(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'miles');
    }

    /**
     * Get distance in meters.
     *
     * @return float
     */
    public function inMeters(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'meters');
    }

    /**
     * Get distance in feet.
     *
     * @return float
     */
    public function inFeet(): float
    {
        return UnitConverter::convert($this->distance, $this->unit, 'feet');
    }

    /**
     * Get duration in minutes.
     *
     * @return float|null
     */
    public function durationInMinutes(): ?float
    {
        return $this->duration ? round($this->duration / 60, 2) : null;
    }

    /**
     * Get duration in hours.
     *
     * @return float|null
     */
    public function durationInHours(): ?float
    {
        return $this->duration ? round($this->duration / 3600, 2) : null;
    }

    /**
     * Get formatted duration (e.g., "2h 30m").
     *
     * @return string|null
     */
    public function formattedDuration(): ?string
    {
        if (!$this->duration) {
            return null;
        }

        $totalSeconds = (int) round($this->duration);
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);

        if ($hours > 0) {
            return "{$hours}h {$minutes}m";
        }

        return "{$minutes}m";
    }

    /**
     * Check if this is a route-based calculation.
     *
     * @return bool
     */
    public function isRoute(): bool
    {
        return $this->type === 'route';
    }

    /**
     * Check if this is a straight-line calculation.
     *
     * @return bool
     */
    public function isStraightLine(): bool
    {
        return $this->type === 'straight';
    }

    /**
     * Convert to array.
     *
     * @return array
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from->toArray(),
            'to' => $this->to->toArray(),
            'distance' => $this->distance,
            'unit' => $this->unit,
            'type' => $this->type,
            'duration' => $this->duration,
            'duration_formatted' => $this->formattedDuration(),
            'summary' => $this->summary,
            'conversions' => [
                'kilometers' => round($this->inKilometers(), 2),
                'miles' => round($this->inMiles(), 2),
                'meters' => round($this->inMeters(), 2),
                'feet' => round($this->inFeet(), 2),
            ],
        ];
    }
}

