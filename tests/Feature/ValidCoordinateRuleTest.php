<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\Rules\ValidCoordinate;
use Abdullmng\Distance\Tests\TestCase;
use Illuminate\Support\Facades\Validator;

class ValidCoordinateRuleTest extends TestCase
{
    public function test_accepts_valid_coordinate_formats(): void
    {
        $rule = new ValidCoordinate();

        $this->assertFalse(Validator::make(['loc' => '40.7128, -74.0060'], ['loc' => $rule])->fails());
        $this->assertFalse(Validator::make(['loc' => ['latitude' => 6.5244, 'longitude' => 3.3792]], ['loc' => $rule])->fails());
        $this->assertFalse(Validator::make(['loc' => ['lat' => 9.0765, 'lng' => 7.3986]], ['loc' => $rule])->fails());
        $this->assertFalse(Validator::make(['loc' => new Coordinate(51.5074, -0.1278)], ['loc' => $rule])->fails());
    }

    public function test_rejects_invalid_or_out_of_range_coordinates(): void
    {
        $rule = new ValidCoordinate();

        $this->assertTrue(Validator::make(['loc' => 'not-a-coord'], ['loc' => $rule])->fails());
        $this->assertTrue(Validator::make(['loc' => '91.0, 0.0'], ['loc' => $rule])->fails());
        $this->assertTrue(Validator::make(['loc' => '0.0, 181.0'], ['loc' => $rule])->fails());
        $this->assertTrue(Validator::make(['loc' => ['lat' => -95, 'lon' => 10]], ['loc' => $rule])->fails());
        $this->assertTrue(Validator::make(['loc' => 12345], ['loc' => $rule])->fails());
    }
}
