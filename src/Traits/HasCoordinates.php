<?php

namespace Abdullmng\Distance\Traits;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\DistanceResult;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

trait HasCoordinates
{
    /**
     * Get the column name for latitude.
     */
    public function getLatitudeColumn(): string
    {
        return property_exists($this, 'latitudeColumn') ? $this->latitudeColumn : 'latitude';
    }

    /**
     * Get the column name for longitude.
     */
    public function getLongitudeColumn(): string
    {
        return property_exists($this, 'longitudeColumn') ? $this->longitudeColumn : 'longitude';
    }

    /**
     * Convert this model's coordinates to a Coordinate DTO.
     */
    public function toCoordinate(): ?Coordinate
    {
        $lat = $this->getAttribute($this->getLatitudeColumn());
        $lon = $this->getAttribute($this->getLongitudeColumn());

        if ($lat === null || $lon === null) {
            return null;
        }

        return new Coordinate((float) $lat, (float) $lon);
    }

    /**
     * Calculate straight-line distance from this model to another model, Coordinate, or address.
     */
    public function distanceTo(mixed $target, ?string $unit = null): DistanceResult
    {
        $origin = $this->toCoordinate();

        if ($origin === null) {
            throw new InvalidArgumentException('Model does not have valid latitude and longitude coordinates.');
        }

        if (is_object($target) && method_exists($target, 'toCoordinate')) {
            $targetCoord = $target->toCoordinate();
            if ($targetCoord === null) {
                throw new InvalidArgumentException('Target model does not have valid latitude and longitude coordinates.');
            }
            $target = $targetCoord;
        }

        return app('distance')->between($origin, $target, $unit);
    }

    /**
     * Scope a query to models within a given radius of a coordinate.
     */
    public function scopeWithinDistance(
        Builder $query,
        float $latitude,
        float $longitude,
        float $radius,
        string $unit = 'kilometers'
    ): Builder {
        [$sql, $bindings] = $this->buildHaversineSql($query, $latitude, $longitude, $unit);

        if (empty($query->getQuery()->columns)) {
            $query->select($query->getModel()->getTable() . '.*');
        }

        return $query
            ->selectRaw("({$sql}) AS distance", $bindings)
            ->whereRaw("({$sql}) <= (? * 1.0)", [...$bindings, $radius]);
    }

    /**
     * Scope a query to order models by distance from a coordinate.
     */
    public function scopeOrderByDistance(
        Builder $query,
        float $latitude,
        float $longitude,
        string $direction = 'asc',
        string $unit = 'kilometers'
    ): Builder {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';
        [$sql, $bindings] = $this->buildHaversineSql($query, $latitude, $longitude, $unit);

        return $query->orderByRaw("({$sql}) {$direction}", $bindings);
    }

    /**
     * Build a parameterized Haversine SQL expression and its bindings.
     *
     * @return array{0: string, 1: array<int, float>}
     */
    private function buildHaversineSql(Builder $query, float $latitude, float $longitude, string $unit): array
    {
        $earthRadius = match ($unit) {
            'miles', 'mi' => 3959.0,
            'meters', 'm' => 6371000.0,
            'feet', 'ft' => 20902231.0,
            default => 6371.0,
        };

        $table = $query->getModel()->getTable();
        $latCol = $query->getGrammar()->wrap("{$table}.{$this->getLatitudeColumn()}");
        $lonCol = $query->getGrammar()->wrap("{$table}.{$this->getLongitudeColumn()}");

        $sql = "(? * 1.0) * acos(min(1.0, max(-1.0, cos(radians(?)) * cos(radians({$latCol})) * cos(radians({$lonCol}) - radians(?)) + sin(radians(?)) * sin(radians({$latCol})))))";

        return [$sql, [$earthRadius, $latitude, $longitude, $latitude]];
    }
}
