<?php

namespace Abdullmng\Distance\Contracts;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\StructuredAddress;
use Abdullmng\Distance\Exceptions\GeocodingException;

interface GeocoderInterface
{
    /**
     * Geocode an address to coordinates.
     *
     * @throws GeocodingException
     */
    public function geocode(string $address): ?Coordinate;

    /**
     * Geocode a structured address to coordinates.
     * Structured addresses provide better accuracy by breaking down address components.
     *
     * @throws GeocodingException
     */
    public function geocodeStructured(StructuredAddress $address): ?Coordinate;

    /**
     * Reverse geocode coordinates to an address.
     *
     * @throws GeocodingException
     */
    public function reverse(float $latitude, float $longitude): ?string;
}
