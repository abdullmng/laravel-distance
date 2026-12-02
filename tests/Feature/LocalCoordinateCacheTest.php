<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Contracts\GeocoderInterface;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\StructuredAddress;
use Abdullmng\Distance\Providers\LocalCoordinateCache;
use Abdullmng\Distance\Tests\TestCase;
use Mockery;

class LocalCoordinateCacheTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_normalizes_keys_passed_to_constructor(): void
    {
        $cache = new LocalCoordinateCache([
            'Main Warehouse, Lagos.' => new Coordinate(6.5244, 3.3792, 'Main Warehouse, Lagos', 1.0, 'local_cache'),
        ]);

        $result = $cache->geocode('  main warehouse   lagos ');

        $this->assertNotNull($result);
        $this->assertSame(6.5244, $result->latitude);
        $this->assertSame(3.3792, $result->longitude);
    }

    public function test_geocode_structured_delegates_to_fallback_geocode_structured_on_cache_miss(): void
    {
        $structured = new StructuredAddress(street: 'Broad St', city: 'Lagos', country: 'Nigeria');
        $expected = new Coordinate(6.4549, 3.3896, 'Broad St, Lagos, Nigeria', 0.92, 'google');

        $fallback = Mockery::mock(GeocoderInterface::class);
        $fallback->shouldNotReceive('geocode');
        $fallback->shouldReceive('geocodeStructured')
            ->once()
            ->with($structured)
            ->andReturn($expected);

        $cache = new LocalCoordinateCache([], $fallback);
        $result = $cache->geocodeStructured($structured);

        $this->assertSame($expected, $result);
        // High-accuracy result (>= 0.8) should now be cached locally
        $this->assertCount(1, $cache->getAll());
    }

    public function test_reverse_matches_within_tolerance(): void
    {
        $cache = new LocalCoordinateCache([
            'Office' => new Coordinate(9.0765, 7.3986, 'Head Office, Abuja'),
        ]);

        $this->assertSame('Head Office, Abuja', $cache->reverse(9.07651, 7.39861));
    }
}
