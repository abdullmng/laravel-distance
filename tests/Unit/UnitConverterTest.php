<?php

namespace Abdullmng\Distance\Tests\Unit;

use Abdullmng\Distance\Support\UnitConverter;
use PHPUnit\Framework\TestCase;

class UnitConverterTest extends TestCase
{
    public function test_converts_between_kilometers_and_miles(): void
    {
        $miles = UnitConverter::convert(10.0, 'kilometers', 'miles');
        $this->assertEqualsWithDelta(6.2137, $miles, 0.001);

        $km = UnitConverter::convert(10.0, 'mi', 'km');
        $this->assertEqualsWithDelta(16.0934, $km, 0.001);
    }

    public function test_converts_meters_and_feet(): void
    {
        $meters = UnitConverter::convert(1.5, 'kilometers', 'meters');
        $this->assertEqualsWithDelta(1500.0, $meters, 0.001);

        $feet = UnitConverter::convert(100.0, 'meters', 'feet');
        $this->assertEqualsWithDelta(328.084, $feet, 0.01);

        $backToMeters = UnitConverter::convert(328.084, 'ft', 'm');
        $this->assertEqualsWithDelta(100.0, $backToMeters, 0.01);
    }

    public function test_returns_same_value_for_identical_or_unknown_units(): void
    {
        $this->assertSame(42.5, UnitConverter::convert(42.5, 'kilometers', 'kilometers'));
        $this->assertSame(42.5, UnitConverter::convert(42.5, 'unknown', 'miles'));
    }
}
