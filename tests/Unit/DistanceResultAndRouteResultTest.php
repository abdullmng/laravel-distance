<?php

namespace Abdullmng\Distance\Tests\Unit;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\DistanceResult;
use Abdullmng\Distance\DTOs\RouteResult;
use PHPUnit\Framework\TestCase;

class DistanceResultAndRouteResultTest extends TestCase
{
    public function test_distance_result_conversions_and_to_array(): void
    {
        $from = new Coordinate(40.7128, -74.0060);
        $to = new Coordinate(34.0522, -118.2437);

        $result = new DistanceResult($from, $to, 100.0, 'kilometers');

        $this->assertSame(100.0, $result->inKilometers());
        $this->assertEqualsWithDelta(62.137, $result->inMiles(), 0.01);
        $this->assertEqualsWithDelta(100000.0, $result->inMeters(), 0.01);
        $this->assertEqualsWithDelta(328083.99, $result->inFeet(), 1.0);

        $array = $result->toArray();
        $this->assertSame(100.0, $array['distance']);
        $this->assertSame('kilometers', $array['unit']);
        $this->assertArrayHasKey('conversions', $array);
    }

    public function test_route_result_duration_formatting_handles_floats_and_hours(): void
    {
        $from = new Coordinate(6.5244, 3.3792);
        $to = new Coordinate(9.0765, 7.3986);

        $routeWithHours = new RouteResult(
            from: $from,
            to: $to,
            distance: 500.0,
            unit: 'kilometers',
            duration: 9000.7, // 2h 30m (float)
            type: 'route'
        );

        $this->assertSame('2h 30m', $routeWithHours->formattedDuration());
        $this->assertSame(150.01, $routeWithHours->durationInMinutes());
        $this->assertSame(2.5, $routeWithHours->durationInHours());
        $this->assertTrue($routeWithHours->isRoute());
        $this->assertFalse($routeWithHours->isStraightLine());

        $shortRoute = new RouteResult($from, $to, 5.0, 'kilometers', duration: 900.0, type: 'straight');
        $this->assertSame('15m', $shortRoute->formattedDuration());
        $this->assertTrue($shortRoute->isStraightLine());

        $noDuration = new RouteResult($from, $to, 5.0, 'kilometers', duration: null);
        $this->assertNull($noDuration->formattedDuration());
        $this->assertNull($noDuration->durationInMinutes());
        $this->assertNull($noDuration->durationInHours());
    }
}
