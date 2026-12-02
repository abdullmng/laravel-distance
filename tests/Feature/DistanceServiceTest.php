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

    public function test_sort_by_distance_nearest_and_within_radius(): void
    {
        $origin = new Coordinate(40.7128, -74.0060); // New York
        $destinations = [
            'LA' => new Coordinate(34.0522, -118.2437),    // ~3944 km
            'Boston' => new Coordinate(42.3601, -71.0589), // ~306 km
            'Philly' => new Coordinate(39.9526, -75.1652), // ~130 km
        ];

        $geocoder = Mockery::mock(GeocoderInterface::class);
        $router = Mockery::mock(RoutingInterface::class);
        $distance = new Distance($geocoder, new DistanceCalculator(), $router);

        $sorted = $distance->sortByDistance($origin, $destinations, 'kilometers');
        $this->assertSame(['Philly', 'Boston', 'LA'], array_column($sorted, 'key'));

        $nearest = $distance->nearest($origin, $destinations, 'kilometers');
        $this->assertSame('Philly', $nearest['key']);

        $within400 = $distance->withinRadius($origin, $destinations, 400.0, 'kilometers');
        $this->assertSame(['Philly', 'Boston'], array_column($within400, 'key'));

        $this->assertNull($distance->nearest($origin, []));
    }

    public function test_sort_by_distance_geocodes_origin_only_once(): void
    {
        $geocoder = Mockery::mock(GeocoderInterface::class);
        $geocoder->shouldReceive('geocode')
            ->once()
            ->with('New York')
            ->andReturn(new Coordinate(40.7128, -74.0060));

        $router = Mockery::mock(RoutingInterface::class);
        $distance = new Distance($geocoder, new DistanceCalculator(), $router);

        $sorted = $distance->sortByDistance('New York', [
            new Coordinate(42.3601, -71.0589),
            new Coordinate(39.9526, -75.1652),
        ]);

        $this->assertCount(2, $sorted);
    }
}
