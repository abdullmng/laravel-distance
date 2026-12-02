<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\Contracts\RoutingInterface;
use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\DTOs\RouteResult;
use Abdullmng\Distance\Exceptions\RoutingException;
use Abdullmng\Distance\Providers\FallbackRouter;
use Abdullmng\Distance\Tests\TestCase;
use Mockery;

class FallbackRouterTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_falls_back_to_next_router_on_exception_or_null(): void
    {
        $from = new Coordinate(6.5244, 3.3792);
        $to = new Coordinate(9.0765, 7.3986);
        $expected = new RouteResult($from, $to, 500.0, 'kilometers');

        $r1 = Mockery::mock(RoutingInterface::class);
        $r1->shouldReceive('route')->once()->andThrow(RoutingException::apiError('OSRM down'));

        $r2 = Mockery::mock(RoutingInterface::class);
        $r2->shouldReceive('route')->once()->andReturn($expected);

        $fallback = new FallbackRouter([$r1, $r2]);
        $result = $fallback->route($from, $to);

        $this->assertSame($expected, $result);
    }

    public function test_throws_last_exception_when_all_routers_fail(): void
    {
        $from = new Coordinate(6.5244, 3.3792);
        $to = new Coordinate(9.0765, 7.3986);

        $r1 = Mockery::mock(RoutingInterface::class);
        $r1->shouldReceive('route')->once()->andThrow(RoutingException::noRouteFound());

        $fallback = new FallbackRouter([$r1]);

        $this->expectException(RoutingException::class);
        $this->expectExceptionMessage('No route found');

        $fallback->route($from, $to);
    }
}
