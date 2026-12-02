<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Contracts\GeocoderInterface;
use Abdullmng\Distance\Contracts\RoutingInterface;
use Abdullmng\Distance\Distance;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\RouteResult;
use Abdullmng\Distance\Exceptions\GeocodingException;
use Abdullmng\Distance\Services\DistanceCalculator;
use Abdullmng\Distance\Tests\TestCase;
use Mockery;

class DistanceServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_unit_method_does_not_mutate_original_instance(): void
    {
        $geocoder = Mockery::mock(GeocoderInterface::class);
        $router = Mockery::mock(RoutingInterface::class);
        $distance = new Distance($geocoder, new DistanceCalculator(), $router, 'kilometers');

        $milesInstance = $distance->unit('miles');

        $this->assertNotSame($distance, $milesInstance);

        $from = new Coordinate(40.7128, -74.0060);
        $to = new Coordinate(34.0522, -118.2437);

        $this->assertSame('miles', $milesInstance->between($from, $to)->unit);
        $this->assertSame('kilometers', $distance->between($from, $to)->unit);
    }

    public function test_route_passes_configured_unit_to_router(): void
    {
        $from = new Coordinate(40.7128, -74.0060);
        $to = new Coordinate(40.7580, -73.9855);

        $geocoder = Mockery::mock(GeocoderInterface::class);
        $router = Mockery::mock(RoutingInterface::class);
        $router->shouldReceive('route')
            ->once()
            ->withArgs(function (Coordinate $f, Coordinate $t, array $options) {
                return ($options['unit'] ?? null) === 'miles'
                    && ($options['mode'] ?? null) === 'driving';
            })
            ->andReturn(new RouteResult($from, $to, 3.5, 'miles'));

        $distance = new Distance($geocoder, new DistanceCalculator(), $router, 'kilometers');
        $result = $distance->unit('miles')->route($from, $to);

        $this->assertSame('miles', $result->unit);
        $this->assertSame(3.5, $result->distance);
    }

    public function test_resolve_coordinate_throws_geocoding_exception_when_geocoder_returns_null(): void
    {
        $geocoder = Mockery::mock(GeocoderInterface::class);
        $geocoder->shouldReceive('geocode')->once()->with('Unknown Place')->andReturnNull();
        $router = Mockery::mock(RoutingInterface::class);

        $distance = new Distance($geocoder, new DistanceCalculator(), $router);

        $this->expectException(GeocodingException::class);
        $this->expectExceptionMessage('Could not geocode address: Unknown Place');

        $distance->between('Unknown Place', '40.7128,-74.0060');
    }

    public function test_between_accepts_coordinate_strings(): void
    {
        $geocoder = Mockery::mock(GeocoderInterface::class);
        $geocoder->shouldNotReceive('geocode');
        $router = Mockery::mock(RoutingInterface::class);

        $distance = new Distance($geocoder, new DistanceCalculator(), $router);
        $result = $distance->between('40.7128, -74.0060', '34.0522,-118.2437');

        $this->assertGreaterThan(3900, $result->distance);
        $this->assertLessThan(4000, $result->distance);
    }
}
