<?php

namespace Abdullmng\Distance\Tests\Unit;

use Abdullmng\Distance\DTOs\StructuredAddress;
use PHPUnit\Framework\TestCase;

class StructuredAddressTest extends TestCase
{
    public function test_can_create_from_array_and_format_to_string(): void
    {
        $address = StructuredAddress::fromArray([
            'house_number' => '12',
            'street' => 'Broad Street',
            'city' => 'Lagos',
            'country' => 'Nigeria',
        ]);

        $this->assertSame('12', $address->houseNumber);
        $this->assertSame('Broad Street', $address->street);
        $this->assertSame('Lagos', $address->city);
        $this->assertSame('Nigeria', $address->country);
        $this->assertSame('No. 12, Broad Street, Lagos, Nigeria', (string) $address);
        $this->assertTrue($address->isValid());
        $this->assertSame(0.5, $address->getQualityScore());
    }

    public function test_is_valid_requires_minimum_components(): void
    {
        $invalid = new StructuredAddress(city: 'Lagos');
        $this->assertFalse($invalid->isValid());

        $valid = new StructuredAddress(city: 'Lagos', country: 'Nigeria');
        $this->assertTrue($valid->isValid());
    }
}
