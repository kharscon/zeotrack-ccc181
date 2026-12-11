<?php

namespace Tests\Feature;

use App\Models\CalibrationOffset;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CalibrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (
            !app()->environment('testing') ||
            DB::connection()->getDatabaseName() !== 'zeotrack_testing' ||
            DB::selectOne('SELECT DATABASE() AS db')->db !== 'zeotrack_testing'
        ) {
            throw new \RuntimeException(
                'Unsafe database connection. Testing stopped.'
            );
        }

        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_default_calibration_preserves_raw_value(): void
    {
        $calibration = new CalibrationOffset([
            'slope' => 1,
            'intercept' => 0,
        ]);

        $this->assertEqualsWithDelta(
            800,
            $calibration->calibrate(800),
            0.01
        );
    }

    public function test_inlet_calibration_is_correct(): void
    {
        $calibration = new CalibrationOffset([
            'sensor_name' => 'SCD41',
            'location' => 'inlet',
            'slope' => 1.02,
            'intercept' => 5,
        ]);

        $this->assertEqualsWithDelta(
            821,
            $calibration->calibrate(800),
            0.01
        );
    }

    public function test_outlet_calibration_is_correct(): void
    {
        $calibration = new CalibrationOffset([
            'sensor_name' => 'SCD41',
            'location' => 'outlet',
            'slope' => 0.98,
            'intercept' => -3,
        ]);

        $this->assertEqualsWithDelta(
            545.8,
            $calibration->calibrate(560),
            0.01
        );
    }

    public function test_calibration_parameters_can_be_stored(): void
    {
        CalibrationOffset::updateOrCreate(
            [
                'sensor_name' => 'SCD41',
                'location' => 'inlet',
            ],
            [
                'slope' => 1.02,
                'intercept' => 5,
                'calibrated_at' => now(),
            ]
        );

        $this->assertDatabaseHas('calibration_offsets', [
            'sensor_name' => 'SCD41',
            'location' => 'inlet',
            'slope' => 1.02,
            'intercept' => 5,
        ]);
    }

    public function test_inlet_and_outlet_have_separate_calibration(): void
    {
        $inlet = CalibrationOffset::updateOrCreate(
            [
                'sensor_name' => 'SCD41',
                'location' => 'inlet',
            ],
            [
                'slope' => 1.02,
                'intercept' => 5,
            ]
        );

        $outlet = CalibrationOffset::updateOrCreate(
            [
                'sensor_name' => 'SCD41',
                'location' => 'outlet',
            ],
            [
                'slope' => 0.98,
                'intercept' => -3,
            ]
        );

        $this->assertNotEquals($inlet->id, $outlet->id);

        $this->assertEqualsWithDelta(
            821,
            $inlet->calibrate(800),
            0.01
        );

        $this->assertEqualsWithDelta(
            545.8,
            $outlet->calibrate(560),
            0.01
        );
    }

    public function test_calibration_parameters_can_be_updated(): void
    {
        $calibration = CalibrationOffset::updateOrCreate(
            [
                'sensor_name' => 'SCD41',
                'location' => 'inlet',
            ],
            [
                'slope' => 1,
                'intercept' => 0,
            ]
        );

        $calibration->update([
            'slope' => 1.05,
            'intercept' => 10,
        ]);

        $this->assertDatabaseHas('calibration_offsets', [
            'id' => $calibration->id,
            'slope' => 1.05,
            'intercept' => 10,
        ]);

        $this->assertEqualsWithDelta(
            850,
            $calibration->fresh()->calibrate(800),
            0.01
        );
    }
}