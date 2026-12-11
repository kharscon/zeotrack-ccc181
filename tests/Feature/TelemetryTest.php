<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ZeoliteModule;
use App\Models\SimulationRun;
use App\Models\CalibrationOffset;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TelemetryTest extends TestCase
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

    private function prepareTelemetry(): array
    {
        $user = User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);

        Sanctum::actingAs($user);

        $module = ZeoliteModule::create([
            'module_code' => 'TEST-' . uniqid(),
            'zeolite_type' => '13X',
            'initial_mass_g' => 500,
            'status' => 'available',
        ]);

        $run = SimulationRun::create([
            'user_id' => $user->id,
            'zeolite_module_id' => $module->id,
            'run_name' => 'PHPUnit Simulation',
            'scenario' => 'normal',
            'status' => 'running',
            'interval_seconds' => 5,
            'started_at' => now(),
        ]);

        foreach (['inlet', 'outlet'] as $location) {
            CalibrationOffset::updateOrCreate(
                [
                    'sensor_name' => 'SCD41',
                    'location' => $location,
                ],
                [
                    'slope' => 1,
                    'intercept' => 0,
                ]
            );
        }

        return [
            'zeolite_module_id' => $module->id,
            'simulation_run_id' => $run->id,

            'inlet_co2_raw' => 800,
            'outlet_co2_raw' => 560,

            'inlet_temperature_c' => 28.5,
            'outlet_temperature_c' => 28.2,

            'inlet_humidity_rh' => 65,
            'outlet_humidity_rh' => 63,

            'inlet_pm1_0' => 10,
            'inlet_pm2_5' => 20,
            'inlet_pm10' => 30,

            'outlet_pm1_0' => 8,
            'outlet_pm2_5' => 15,
            'outlet_pm10' => 25,

            'mass_g' => 500.25,
            'is_simulated' => true,
        ];
    }

    public function test_valid_telemetry_is_stored(): void
    {
        $data = $this->prepareTelemetry();

        $response = $this->postJson(
            '/api/v1/telemetry',
            $data
        );

        $response->assertStatus(201);

        $this->assertDatabaseHas('sensor_readings', [
            'simulation_run_id' => $data['simulation_run_id'],
            'inlet_co2_ppm' => 800,
            'outlet_co2_ppm' => 560,
            'inlet_temperature_c' => 28.5,
            'outlet_temperature_c' => 28.2,
            'inlet_humidity_rh' => 65,
            'outlet_humidity_rh' => 63,
            'inlet_pm1_0' => 10,
            'inlet_pm2_5' => 20,
            'inlet_pm10' => 30,
            'outlet_pm1_0' => 8,
            'outlet_pm2_5' => 15,
            'outlet_pm10' => 25,
            'mass_g' => 500.25,
            'is_simulated' => true,
        ]);
    }

    public function test_removal_efficiency_is_calculated(): void
    {
        $data = $this->prepareTelemetry();

        $this->postJson('/api/v1/telemetry', $data)
            ->assertStatus(201);

        $this->assertDatabaseHas('sensor_readings', [
            'simulation_run_id' => $data['simulation_run_id'],
            'removal_efficiency' => 30.00,
        ]);
    }

    public function test_invalid_co2_is_rejected(): void
    {
        $data = $this->prepareTelemetry();

        $data['inlet_co2_raw'] = -100;

        $this->postJson('/api/v1/telemetry', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('inlet_co2_raw');
    }

    public function test_invalid_humidity_is_rejected(): void
    {
        $data = $this->prepareTelemetry();

        $data['inlet_humidity_rh'] = 150;

        $this->postJson('/api/v1/telemetry', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('inlet_humidity_rh');
    }

    public function test_zero_inlet_co2_is_rejected(): void
    {
        $data = $this->prepareTelemetry();

        $data['inlet_co2_raw'] = 0;

        $this->postJson('/api/v1/telemetry', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('inlet_co2_raw');
    }

    public function test_unauthenticated_telemetry_is_rejected(): void
    {
        $this->postJson('/api/v1/telemetry', [])
            ->assertStatus(401);
    }
}