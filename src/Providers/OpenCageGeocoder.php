<?php

namespace Abdullmng\Distance\Providers;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\StructuredAddress;
use Abdullmng\Distance\Exceptions\GeocodingException;
use Abdullmng\Distance\Support\HttpClientFactory;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;

class OpenCageGeocoder extends AbstractGeocoder
{
    public function __construct(array $config)
    {
        $this->config = $config;

        if (empty($config['api_key'])) {
            throw GeocodingException::noApiKey();
        }

        $this->client = HttpClientFactory::create([
            'base_uri' => $config['url'] ?? 'https://api.opencagedata.com/geocode/v1/json',
            'timeout' => $config['timeout'] ?? 10,
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function geocode(string $address): ?Coordinate
    {
        $cacheKey = $this->getCacheKey('geocode', $address);

        if ($this->isCacheEnabled() && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = $this->client->get('', [
                'query' => [
                    'q' => $address,
                    'key' => $this->config['api_key'],
                    'limit' => 1,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (empty($data['results'])) {
                throw GeocodingException::invalidAddress($address);
            }

            $result = $data['results'][0];
            $geometry = $result['geometry'];

            // Calculate accuracy score
            $accuracy = $this->calculateAccuracy($result, $address);

            $coordinate = new Coordinate(
                latitude: (float) $geometry['lat'],
                longitude: (float) $geometry['lng'],
                formattedAddress: $result['formatted'] ?? null,
                accuracy: $accuracy,
                source: 'opencage',
                metadata: [
                    'confidence' => $result['confidence'] ?? null,
                    'components' => $result['components'] ?? null,
                ]
            );

            if ($this->isCacheEnabled()) {
                Cache::put($cacheKey, $coordinate, $this->getCacheDuration());
            }

            return $coordinate;
        } catch (GuzzleException $e) {
            throw GeocodingException::apiError($e->getMessage());
        }
    }

    /**
     * {@inheritdoc}
     */
    public function reverse(float $latitude, float $longitude): ?string
    {
        $cacheKey = $this->getCacheKey('reverse', "{$latitude},{$longitude}");

        if ($this->isCacheEnabled() && Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            $response = $this->client->get('', [
                'query' => [
                    'q' => "{$latitude},{$longitude}",
                    'key' => $this->config['api_key'],
                    'limit' => 1,
                    'no_annotations' => 1,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (empty($data['results'])) {
                return null;
            }

            $address = $data['results'][0]['formatted'];

            if ($this->isCacheEnabled()) {
                Cache::put($cacheKey, $address, $this->getCacheDuration());
            }

            return $address;
        } catch (GuzzleException $e) {
            throw GeocodingException::apiError($e->getMessage());
        }
    }

    /**
     * Calculate accuracy score for OpenCage result.
     *
     * @param array $result
     * @param string $originalAddress
     * @return float
     */
    private function calculateAccuracy(array $result, string $originalAddress): float
    {
        // OpenCage provides confidence score (1-10)
        $confidence = isset($result['confidence']) ? ((float) $result['confidence'] / 10) : 0.5;

        // Check result type/category
        $type = $result['components']['_type'] ?? '';
        $typeAccuracy = $type !== '' ? $this->getTypeAccuracy($type) : 0.5;

        // Check word matching (returnedAddress, originalAddress)
        $formatted = $result['formatted'] ?? '';
        $matchAccuracy = $this->calculateMatchAccuracy($formatted, $originalAddress);

        $score = ($confidence * 0.4) + ($typeAccuracy * 0.35) + ($matchAccuracy * 0.25);

        return max(0.0, min(1.0, $score));
    }

    /**
     * Get cache key with provider prefix.
     *
     * @param string $type
     * @param string $value
     * @return string
     */
    protected function getCacheKey(string $type, string $value): string
    {
        $prefix = config('distance.cache.prefix', 'geocoding');
        return "{$prefix}:opencage:{$type}:" . md5($value);
    }
}
