<?php

namespace Abdullmng\Distance\Contracts;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\RouteResult;

interface RoutingInterface
{
    /**
     * Calculate route between two coordinates.
     *
     * @param  array  $options  Additional options (e.g., mode: driving, walking, cycling)
     */
    public function route(Coordinate $from, Coordinate $to, array $options = []): ?RouteResult;
}
