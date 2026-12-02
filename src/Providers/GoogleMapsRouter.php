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

class GoogleMapsRouter implements RoutingInterface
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

        $this->client = HttpClientFactory::create([
            'base_uri' => $config['url'] ?? 'https://maps.googleapis.com/maps/api/directions/',
            'timeout' => $config['timeout'] ?? 10,
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function route(Coordinate $from, Coordinate $to, array $options = []): ?RouteResult
    {
        $mode = $options['mode'] ?? 'driving';
        $unit = $options['unit'] ?? $this->config['unit'] ?? 'kilometers';

        // Google Maps modes: driving, walking, bicycling, transit
        $googleMode = match ($mode) {
            'driving', 'car' => 'driving',
            'cycling', 'bike', 'bicycle' => 'bicycling',
            'walking', 'foot' => 'walking',
            'transit' => 'transit',
            default => 'driving',
        };

        $cacheKey = $this->getCacheKey('route', "{$googleMode}:{$unit}:{$from->latitude},{$from->longitude}:{$to->latitude},{$to->longitude}");

        if ($this->isCacheEnabled() && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = $this->client->get('json', [
                'query' => [
                    'origin' => "{$from->latitude},{$from->longitude}",
                    'destination' => "{$to->latitude},{$to->longitude}",
                    'mode' => $googleMode,
                    'key' => $this->config['api_key'],
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (! is_array($data) || ($data['status'] ?? null) !== 'OK' || empty($data['routes'])) {
                throw RoutingException::noRouteFound();
            }

            $route = $data['routes'][0];
            $leg = $route['legs'][0];

            // Google returns distance in meters
            $distanceInMeters = (float) $leg['distance']['value'];
            $distance = UnitConverter::convert($distanceInMeters, 'meters', $unit);

            $steps = [];
            if (! empty($leg['steps'])) {
                foreach ($leg['steps'] as $step) {
                    $steps[] = [
                        'distance' => $step['distance']['value'],
                        'duration' => $step['duration']['value'],
                        'instruction' => strip_tags($step['html_instructions'] ?? ''),
                        'name' => '',
                    ];
                }
            }

            $routeResult = new RouteResult(
                from: $from,
                to: $to,
                distance: $distance,
                unit: $unit,
                duration: $leg['duration']['value'], // in seconds
                steps: $steps,
                polyline: $route['overview_polyline']['points'] ?? null,
                summary: $leg['summary'] ?? "Route via Google Maps ({$googleMode})",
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
