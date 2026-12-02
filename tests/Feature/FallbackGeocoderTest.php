<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Contracts\GeocoderInterface;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\Exceptions\GeocodingException;
use Abdullmng\Distance\Providers\FallbackGeocoder;
use Abdullmng\Distance\Tests\TestCase;
use Mockery;

class FallbackGeocoderTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_falls_back_when_first_provider_throws_or_returns_low_accuracy(): void
    {
        $low = new Coordinate(6.5, 3.3, 'Lagos', 0.3, 'nominatim');
        $high = new Coordinate(6.5244, 3.3792, '12 Broad St, Lagos', 0.9, 'google');

        $p1 = Mockery::mock(GeocoderInterface::class);
        $p1->shouldReceive('geocode')->once()->andReturn($low);

        $p2 = Mockery::mock(GeocoderInterface::class);
        $p2->shouldReceive('geocode')->once()->andReturn($high);

        $fallback = new FallbackGeocoder([$p1, $p2], 0.5);
        $result = $fallback->geocode('12 Broad St, Lagos');

        $this->assertSame($high, $result);
    }

    public function test_returns_best_result_below_threshold_if_no_better_provider(): void
    {
        $low = new Coordinate(6.5, 3.3, 'Lagos', 0.35, 'nominatim');

        $p1 = Mockery::mock(GeocoderInterface::class);
        $p1->shouldReceive('geocode')->once()->andReturn($low);

        $p2 = Mockery::mock(GeocoderInterface::class);
        $p2->shouldReceive('geocode')->once()->andThrow(GeocodingException::apiError('Timeout'));

        $fallback = new FallbackGeocoder([$p1, $p2], 0.5);
        $result = $fallback->geocode('Lagos');

        $this->assertSame($low, $result);
    }

    public function test_throws_last_exception_when_all_providers_fail(): void
    {
        $p1 = Mockery::mock(GeocoderInterface::class);
        $p1->shouldReceive('geocode')->once()->andThrow(GeocodingException::rateLimitExceeded('nominatim'));

        $fallback = new FallbackGeocoder([$p1], 0.5);

        $this->expectException(GeocodingException::class);
        $this->expectExceptionMessage('Rate limit exceeded');

        $fallback->geocode('Lagos');
    }
}
