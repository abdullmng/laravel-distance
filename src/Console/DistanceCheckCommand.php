<?php

namespace Abdullmng\Distance\Console;

use Abdullmng\Distance\Contracts\GeocoderInterface;
use Abdullmng\Distance\Contracts\RoutingInterface;
use Abdullmng\Distance\Distance;
use Illuminate\Console\Command;
use Throwable;

class DistanceCheckCommand extends Command
{
    protected $signature = 'distance:check
        {--geocode= : Optional address to test geocoding}
        {--route= : Optional "from|to" pair to test routing}';

    protected $description = 'Verify laravel-distance provider configuration and connectivity';

    public function handle(): int
    {
        $this->info('Checking laravel-distance configuration...');

        $geocodingProvider = config('distance.default_provider', 'nominatim');
        $routingProvider = config('distance.default_routing_provider', 'osrm');
        $unit = config('distance.unit', 'kilometers');
        $cacheEnabled = config('distance.cache.enabled', true) ? 'enabled' : 'disabled';

        $this->line("Default Unit: {$unit}");
        $this->line("Cache: {$cacheEnabled}");
        $this->line("Geocoding Provider: {$geocodingProvider}");
        $this->line("Routing Provider: {$routingProvider}");

        $hasErrors = false;

        try {
            $geocoder = app(GeocoderInterface::class);
            $this->info('Geocoder resolved: ' . get_class($geocoder));
        } catch (Throwable $e) {
            $this->error('Geocoder configuration error: ' . $e->getMessage());
            $hasErrors = true;
        }

        try {
            $router = app(RoutingInterface::class);
            $this->info('Router resolved: ' . get_class($router));
        } catch (Throwable $e) {
            $this->error('Router configuration error: ' . $e->getMessage());
            $hasErrors = true;
        }

        if ($hasErrors) {
            return self::FAILURE;
        }

        if ($address = $this->option('geocode')) {
            try {
                $coord = app(Distance::class)->geocode($address);
                if ($coord === null) {
                    $this->warn("No geocode result found for: {$address}");
                } else {
                    $this->info("Geocoded '{$address}' => {$coord->latitude}, {$coord->longitude} (source: {$coord->source})");
                }
            } catch (Throwable $e) {
                $this->error('Geocoding test failed: ' . $e->getMessage());
                return self::FAILURE;
            }
        }

        if ($routeSpec = $this->option('route')) {
            $parts = explode('|', $routeSpec, 2);
            if (count($parts) !== 2) {
                $this->error('Invalid --route format. Expected "from|to".');
                return self::FAILURE;
            }

            try {
                $route = app(Distance::class)->route(trim($parts[0]), trim($parts[1]));
                $this->info("Route distance: {$route->distance} {$route->unit} (duration: " . ($route->formattedDuration() ?? 'N/A') . ')');
            } catch (Throwable $e) {
                $this->error('Routing test failed: ' . $e->getMessage());
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
