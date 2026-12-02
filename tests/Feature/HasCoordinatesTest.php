<?php

namespace Abdullmng\Distance\Tests\Feature;

use Abdullmng\Distance\DTOs\Coordinate;
use Abdullmng\Distance\Tests\TestCase;
use Abdullmng\Distance\Traits\HasCoordinates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

class HasCoordinatesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Ensure SQLite has trig math functions available in all PHP builds
        $pdo = DB::connection()->getPdo();
        if (method_exists($pdo, 'sqliteCreateFunction')) {
            $pdo->sqliteCreateFunction('acos', 'acos', 1);
            $pdo->sqliteCreateFunction('cos', 'cos', 1);
            $pdo->sqliteCreateFunction('sin', 'sin', 1);
            $pdo->sqliteCreateFunction('radians', 'deg2rad', 1);
        }

        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });
    }

    public function test_to_coordinate_and_distance_to(): void
    {
        $ny = TestStore::create(['name' => 'NY Store', 'latitude' => 40.7128, 'longitude' => -74.0060]);
        $philly = TestStore::create(['name' => 'Philly Store', 'latitude' => 39.9526, 'longitude' => -75.1652]);

        $coord = $ny->toCoordinate();
        $this->assertInstanceOf(Coordinate::class, $coord);
        $this->assertSame(40.7128, $coord->latitude);

        $result = $ny->distanceTo($philly, 'kilometers');
        $this->assertGreaterThan(120, $result->distance);
        $this->assertLessThan(140, $result->distance);
    }

    public function test_to_coordinate_returns_null_when_missing_and_distance_to_throws(): void
    {
        $empty = TestStore::create(['name' => 'Empty', 'latitude' => null, 'longitude' => null]);

        $this->assertNull($empty->toCoordinate());

        $this->expectException(InvalidArgumentException::class);
        $empty->distanceTo(new Coordinate(40.7128, -74.0060));
    }

    public function test_within_distance_and_order_by_distance_scopes(): void
    {
        TestStore::create(['name' => 'LA', 'latitude' => 34.0522, 'longitude' => -118.2437]);
        TestStore::create(['name' => 'Boston', 'latitude' => 42.3601, 'longitude' => -71.0589]);
        TestStore::create(['name' => 'Philly', 'latitude' => 39.9526, 'longitude' => -75.1652]);

        $nearby = TestStore::query()
            ->withinDistance(40.7128, -74.0060, 400, 'kilometers')
            ->orderByDistance(40.7128, -74.0060, 'asc', 'kilometers')
            ->get();

        $this->assertCount(2, $nearby);
        $this->assertSame(['Philly', 'Boston'], $nearby->pluck('name')->all());
        $this->assertNotNull($nearby->first()->distance);
    }
}

class TestStore extends Model
{
    use HasCoordinates;

    protected $table = 'stores';

    protected $guarded = [];
}
