<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Contracts\GeocoderInterface;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\Tests\TestCase;
use Mockery;

class DistanceCheckCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_distance_check_succeeds_with_default_config(): void
    {
        $this->artisan('distance:check')
            ->expectsOutputToContain('Geocoder resolved:')
            ->expectsOutputToContain('Router resolved:')
            ->assertExitCode(0);
    }

    public function test_distance_check_fails_when_provider_lacks_api_key(): void
    {
        config()->set('distance.default_provider', 'google');
        config()->set('distance.providers.google.api_key', null);
        $this->app->forgetInstance(GeocoderInterface::class);

        $this->artisan('distance:check')
            ->expectsOutputToContain('Geocoder configuration error:')
            ->assertExitCode(1);
    }

    public function test_distance_check_runs_optional_geocode_option(): void
    {
        $geocoder = Mockery::mock(GeocoderInterface::class);
        $geocoder->shouldReceive('geocode')
            ->once()
            ->with('Lagos')
            ->andReturn(new Coordinate(6.5244, 3.3792, 'Lagos, Nigeria', 0.9, 'nominatim'));

        $this->app->instance(GeocoderInterface::class, $geocoder);

        $this->artisan('distance:check', ['--geocode' => 'Lagos'])
            ->expectsOutputToContain("Geocoded 'Lagos' => 6.5244, 3.3792")
            ->assertExitCode(0);
    }
}
