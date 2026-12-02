<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Contracts\GeocoderInterface;
use Abdullmng\Distance\Contracts\RoutingInterface;
use Abdullmng\Distance\Distance;
use Abdullmng\Distance\DistanceServiceProvider;
use Abdullmng\Distance\Facades\Distance as DistanceFacade;
use Abdullmng\Distance\Providers\FallbackGeocoder;
use Abdullmng\Distance\Providers\FallbackRouter;
use Abdullmng\Distance\Providers\LocalCoordinateCache;
use Abdullmng\Distance\Providers\NominatimGeocoder;
use Abdullmng\Distance\Providers\OsrmRouter;
use Abdullmng\Distance\Services\DistanceCalculator;
use Abdullmng\Distance\Tests\TestCase;

class DistanceServiceProviderTest extends TestCase
{
    public function test_registers_core_bindings_and_facade(): void
    {
        $this->assertInstanceOf(NominatimGeocoder::class, $this->app->make(GeocoderInterface::class));
        $this->assertInstanceOf(OsrmRouter::class, $this->app->make(RoutingInterface::class));
        $this->assertInstanceOf(DistanceCalculator::class, $this->app->make(DistanceCalculator::class));
        $this->assertInstanceOf(Distance::class, $this->app->make(Distance::class));
        $this->assertInstanceOf(Distance::class, $this->app->make('distance'));
        $this->assertSame($this->app->make('distance'), DistanceFacade::getFacadeRoot());
    }

    public function test_provides_includes_routing_interface(): void
    {
        $provider = new DistanceServiceProvider($this->app);
        $provides = $provider->provides();

        $this->assertContains(GeocoderInterface::class, $provides);
        $this->assertContains(RoutingInterface::class, $provides);
        $this->assertContains(DistanceCalculator::class, $provides);
        $this->assertContains(Distance::class, $provides);
        $this->assertContains('distance', $provides);
    }

    public function test_wraps_geocoder_with_local_coordinate_cache_when_configured(): void
    {
        config()->set('distance.local_coordinates', [
            'Main Warehouse Lagos' => ['lat' => 6.5244, 'lon' => 3.3792, 'formatted' => 'Main Warehouse, Lagos'],
        ]);

        $this->app->forgetInstance(GeocoderInterface::class);
        $geocoder = $this->app->make(GeocoderInterface::class);

        $this->assertInstanceOf(LocalCoordinateCache::class, $geocoder);
        $coordinate = $geocoder->geocode('Main Warehouse Lagos');
        $this->assertNotNull($coordinate);
        $this->assertSame(6.5244, $coordinate->latitude);
        $this->assertSame('local_cache', $coordinate->source);
    }

    public function test_uses_fallback_geocoder_when_enabled(): void
    {
        config()->set('distance.use_fallback_chain', true);
        config()->set('distance.fallback_providers', ['nominatim']);
        config()->set('distance.local_coordinates', []);

        $this->app->forgetInstance(GeocoderInterface::class);
        $geocoder = $this->app->make(GeocoderInterface::class);

        $this->assertInstanceOf(FallbackGeocoder::class, $geocoder);
    }

    public function test_uses_fallback_router_when_enabled(): void
    {
        config()->set('distance.use_routing_fallback', true);
        config()->set('distance.fallback_routing_providers', ['osrm']);

        $this->app->forgetInstance(RoutingInterface::class);
        $router = $this->app->make(RoutingInterface::class);

        $this->assertInstanceOf(FallbackRouter::class, $router);
    }
}
