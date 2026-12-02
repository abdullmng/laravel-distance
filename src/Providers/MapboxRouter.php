<?php

namespace Abdullmng\Distance\Providers;

use Abdullmng\Distance\Contracts\RoutingInterface;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\RouteResult;
use Abdullmng\Distance\Exceptions\RoutingException;
use Abdullmng\Distance\Support\HttpClientFactory;
use Abdullmng\Distance\Support\UnitConverter;
use Abdullmng\Distance\Traits\CacheableRouting;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;

class MapboxRouter implements RoutingInterface
{
    use CacheableRouting;

    private Client $client;

    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;

        if (empty($config['api_key'])) {
            throw RoutingException::noApiKey();
        }

        // Ensure base_uri ends with / for proper path resolution
        $baseUri = rtrim($config['url'] ?? 'https://api.mapbox.com/directions/v5/mapbox', '/').'/';

        $this->client = HttpClientFactory::create([
            'base_uri' => $baseUri,
            'timeout' => $config['timeout'] ?? 10,
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function route(Coordinate $from, Coordinate $to, array $options = []): ?RouteResult
    {
        $profile = $options['mode'] ?? 'driving';
        $unit = $options['unit'] ?? $this->config['unit'] ?? 'kilometers';

        // Mapbox profiles: driving-traffic, driving, walking, cycling
        $mapboxProfile = match ($profile) {
            'driving', 'car' => 'driving',
            'cycling', 'bike', 'bicycle' => 'cycling',
            'walking', 'foot' => 'walking',
            default => 'driving',
        };

        $cacheKey = $this->getCacheKey('route', "{$mapboxProfile}:{$unit}:{$from->longitude},{$from->latitude}:{$to->longitude},{$to->latitude}");

        if ($this->isCacheEnabled() && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            // Mapbox format: /{profile}/{lon},{lat};{lon},{lat}
            $path = "{$mapboxProfile}/{$from->longitude},{$from->latitude};{$to->longitude},{$to->latitude}";

            $response = $this->client->get($path, [
                'query' => [
                    'access_token' => $this->config['api_key'],
                    'geometries' => 'polyline',
                    'steps' => 'true',
                    'overview' => 'full',
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (! is_array($data) || empty($data['routes'])) {
                throw RoutingException::noRouteFound();
            }

            $route = $data['routes'][0];

            // Mapbox returns distance in meters
            $distanceInMeters = (float) $route['distance'];
            $distance = UnitConverter::convert($distanceInMeters, 'meters', $unit);

            $steps = [];
            if (! empty($route['legs'][0]['steps'])) {
                foreach ($route['legs'][0]['steps'] as $step) {
                    $steps[] = [
                        'distance' => $step['distance'],
                        'duration' => $step['duration'],
                        'instruction' => $step['maneuver']['instruction'] ?? '',
                        'name' => $step['name'] ?? '',
                    ];
                }
            }

            $routeResult = new RouteResult(
                from: $from,
                to: $to,
                distance: $distance,
                unit: $unit,
                duration: $route['duration'], // in seconds
                steps: $steps,
                polyline: $route['geometry'] ?? null,
                summary: "Route via Mapbox ({$mapboxProfile})",
                type: 'route'
            );

            if ($this->isCacheEnabled()) {
                Cache::put($cacheKey, $routeResult, $this->getCacheDuration());
            }

            return $routeResult;
        } catch (GuzzleException $e) {
            throw RoutingException::apiError($e->getMessage());
        }
    }
}
