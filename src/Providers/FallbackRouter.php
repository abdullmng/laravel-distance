<?php

namespace Abdullmng\Distance\Providers;

use Abdullmng\Distance\Contracts\RoutingInterface;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\RouteResult;
use Abdullmng\Distance\Exceptions\RoutingException;
use Illuminate\Support\Facades\Log;

/**
 * Fallback router that tries multiple routing providers in order.
 * Useful for trying free providers (e.g. OSRM) first, then falling back
 * to paid providers (e.g. Mapbox, Google) when a route fails.
 */
class FallbackRouter implements RoutingInterface
{
    /** @var RoutingInterface[] */
    private array $routers;

    /**
     * @param RoutingInterface[] $routers
     */
    public function __construct(array $routers)
    {
        $this->routers = $routers;
    }

    /**
     * {@inheritdoc}
     */
    public function route(Coordinate $from, Coordinate $to, array $options = []): ?RouteResult
    {
        $lastException = null;

        foreach ($this->routers as $router) {
            try {
                $result = $router->route($from, $to, $options);

                if ($result !== null) {
                    return $result;
                }
            } catch (RoutingException $e) {
                $lastException = $e;
                Log::warning('Routing failed with provider ' . get_class($router) . ': ' . $e->getMessage());
            }
        }

        if ($lastException !== null) {
            throw $lastException;
        }

        throw RoutingException::noRouteFound();
    }
}
