<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\StructuredAddress;
use Abdullmng\Distance\Providers\GoogleMapsGeocoder;
use Abdullmng\Distance\Providers\GoogleMapsRouter;
use Abdullmng\Distance\Providers\MapboxGeocoder;
use Abdullmng\Distance\Providers\MapboxRouter;
use Abdullmng\Distance\Providers\NominatimGeocoder;
use Abdullmng\Distance\Providers\OpenCageGeocoder;
use Abdullmng\Distance\Providers\OsrmRouter;
use Abdullmng\Distance\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use ReflectionProperty;

class ProvidersHttpTest extends TestCase
{
    private function injectMockClient(object $provider, array $responses): MockHandler
    {
        $mock = new MockHandler($responses);
        $client = new Client(['handler' => HandlerStack::create($mock)]);

        $prop = new ReflectionProperty($provider, 'client');
        $prop->setAccessible(true);
        $prop->setValue($provider, $client);

        return $mock;
    }

    public function test_nominatim_geocoder_geocode_and_cache(): void
    {
        Cache::flush();

        $geocoder = new NominatimGeocoder(['url' => 'https://nominatim.openstreetmap.org']);
        $mock = $this->injectMockClient($geocoder, [
            new Response(200, [], json_encode([[
                'lat' => '6.5244',
                'lon' => '3.3792',
                'display_name' => 'Lagos, Nigeria',
                'type' => 'city',
                'importance' => 0.7,
            ]])),
        ]);

        $first = $geocoder->geocode('Lagos, Nigeria');
        $second = $geocoder->geocode('Lagos, Nigeria');

        $this->assertNotNull($first);
        $this->assertSame(6.5244, $first->latitude);
        $this->assertSame('nominatim', $first->source);
        $this->assertSame($first->latitude, $second->latitude);
        $this->assertSame(0, $mock->count());
    }

    public function test_google_maps_geocoder_accuracy_reflects_location_type(): void
    {
        Cache::flush();

        $geocoder = new GoogleMapsGeocoder(['api_key' => 'test-key']);
        $this->injectMockClient($geocoder, [
            new Response(200, [], json_encode([
                'status' => 'OK',
                'results' => [[
                    'formatted_address' => '1600 Amphitheatre Pkwy, Mountain View, CA',
                    'geometry' => [
                        'location' => ['lat' => 37.422, 'lng' => -122.084],
                        'location_type' => 'ROOFTOP',
                    ],
                    'types' => ['street_address'],
                ]],
            ])),
            new Response(200, [], json_encode([
                'status' => 'OK',
                'results' => [[
                    'formatted_address' => 'Nigeria',
                    'geometry' => [
                        'location' => ['lat' => 9.082, 'lng' => 8.6753],
                        'location_type' => 'APPROXIMATE',
                    ],
                    'types' => ['country'],
                ]],
            ])),
        ]);

        $rooftop = $geocoder->geocode('1600 Amphitheatre Pkwy');
        $approx = $geocoder->geocode('Some Unknown Street, Nigeria');

        $this->assertGreaterThanOrEqual(0.7, $rooftop->accuracy);
        $this->assertLessThan(0.5, $approx->accuracy);
    }

    public function test_mapbox_and_opencage_geocoders_support_structured_and_reverse(): void
    {
        Cache::flush();

        $mapbox = new MapboxGeocoder(['api_key' => 'test-key']);
        $this->injectMockClient($mapbox, [
            new Response(200, [], json_encode([
                'features' => [[
                    'geometry' => ['coordinates' => [-74.006, 40.7128]],
                    'place_name' => '123 Main St, New York, NY',
                    'relevance' => 0.95,
                    'place_type' => ['address'],
                ]],
            ])),
            new Response(200, [], json_encode([
                'features' => [['place_name' => 'New York, NY']],
            ])),
        ]);

        $structured = new StructuredAddress(street: '123 Main St', city: 'New York', country: 'USA');
        $coord = $mapbox->geocodeStructured($structured);
        $this->assertSame(40.7128, $coord->latitude);
        $this->assertTrue($coord->metadata['structured']);
        $this->assertSame('New York, NY', $mapbox->reverse(40.7128, -74.006));

        $opencage = new OpenCageGeocoder(['api_key' => 'test-key']);
        $this->injectMockClient($opencage, [
            new Response(200, [], json_encode([
                'results' => [[
                    'geometry' => ['lat' => 51.5074, 'lng' => -0.1278],
                    'formatted' => 'London, UK',
                    'confidence' => 9,
                    'components' => ['_type' => 'city'],
                ]],
            ])),
        ]);

        $london = $opencage->geocode('London');
        $this->assertSame('opencage', $london->source);
        $this->assertSame(51.5074, $london->latitude);
    }

    public function test_routers_scope_cache_by_provider_mode_and_unit(): void
    {
        Cache::flush();

        $from = new Coordinate(6.5244, 3.3792);
        $to = new Coordinate(9.0765, 7.3986);

        $osrm = new OsrmRouter(['unit' => 'kilometers']);
        $mock = $this->injectMockClient($osrm, [
            new Response(200, [], json_encode([
                'routes' => [[
                    'distance' => 10000.0, // 10 km
                    'duration' => 600.0,
                    'geometry' => 'abc',
                    'legs' => [['steps' => []]],
                ]],
            ])),
            new Response(200, [], json_encode([
                'routes' => [[
                    'distance' => 12000.0, // 12 km walking
                    'duration' => 7200.0,
                    'geometry' => 'def',
                    'legs' => [['steps' => []]],
                ]],
            ])),
        ]);

        $drivingKm = $osrm->route($from, $to, ['mode' => 'driving', 'unit' => 'kilometers']);
        $walkingMiles = $osrm->route($from, $to, ['mode' => 'walking', 'unit' => 'miles']);

        $this->assertEqualsWithDelta(10.0, $drivingKm->distance, 0.001);
        $this->assertSame('kilometers', $drivingKm->unit);

        $this->assertEqualsWithDelta(12000.0 / 1609.34, $walkingMiles->distance, 0.01);
        $this->assertSame('miles', $walkingMiles->unit);
        $this->assertSame(0, $mock->count());

        // Mapbox & Google routers with same coordinates must not hit OSRM's cache
        $mapbox = new MapboxRouter(['api_key' => 'test-key', 'unit' => 'kilometers']);
        $this->injectMockClient($mapbox, [
            new Response(200, [], json_encode([
                'routes' => [[
                    'distance' => 15000.0,
                    'duration' => 900.0,
                    'geometry' => 'mbx',
                    'legs' => [['steps' => []]],
                ]],
            ])),
        ]);
        $mbxRoute = $mapbox->route($from, $to, ['mode' => 'driving', 'unit' => 'kilometers']);
        $this->assertEqualsWithDelta(15.0, $mbxRoute->distance, 0.001);

        $google = new GoogleMapsRouter(['api_key' => 'test-key', 'unit' => 'kilometers']);
        $this->injectMockClient($google, [
            new Response(200, [], json_encode([
                'status' => 'OK',
                'routes' => [[
                    'overview_polyline' => ['points' => 'ggl'],
                    'legs' => [[
                        'distance' => ['value' => 20000],
                        'duration' => ['value' => 1200],
                        'summary' => 'I-95',
                        'steps' => [],
                    ]],
                ]],
            ])),
        ]);
        $gglRoute = $google->route($from, $to, ['mode' => 'driving', 'unit' => 'kilometers']);
        $this->assertEqualsWithDelta(20.0, $gglRoute->distance, 0.001);
    }
}
