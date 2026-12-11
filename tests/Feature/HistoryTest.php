<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ZeoliteModule;
use App\Models\SimulationRun;
use App\Models\SensorReading;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HistoryTest extends TestCase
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

    private function createReading(
        User $user,
        float $inlet = 800,
        float $outlet = 560
    ): SensorReading
    {
        $module = ZeoliteModule::create([
            'module_code' => 'TEST-' . uniqid(),
            'zeolite_type' => '13X',
            'initial_mass_g' => 500,
            'status' => 'available',
        ]);

        $run = SimulationRun::create([
            'user_id' => $user->id,
            'zeolite_module_id' => $module->id,
            'run_name' => 'History Test Simulation',
            'scenario' => 'normal',
            'status' => 'stopped',
            'interval_seconds' => 5,
            'started_at' => now()->subMinute(),
            'ended_at' => now(),
        ]);

        return SensorReading::create([
            'zeolite_module_id' => $module->id,
            'simulation_run_id' => $run->id,

            'inlet_co2_raw' => $inlet,
            'outlet_co2_raw' => $outlet,
            'inlet_co2_ppm' => $inlet,
            'outlet_co2_ppm' => $outlet,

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

            'removal_efficiency' =>
                (($inlet - $outlet) / $inlet) * 100,

            'is_simulated' => true,
            'recorded_at' => now(),
        ]);
    }

    private function analyst(): User
    {
        return User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);
    }

    public function test_history_page_can_be_accessed(): void
    {
        $this->actingAs($this->analyst())
            ->get('/history')
            ->assertStatus(200);
    }

    public function test_historical_readings_are_displayed(): void
    {
        $user = $this->analyst();

        $reading = $this->createReading($user);

        $this->actingAs($user)
            ->get('/history')
            ->assertStatus(200)
            ->assertViewHas('readings', function ($readings) use ($reading) {
                return $readings->contains('id', $reading->id);
            });
    }

    public function test_history_can_be_filtered_by_module(): void
    {
        $user = $this->analyst();

        $first = $this->createReading($user);
        $second = $this->createReading($user, 1000, 700);

        $this->actingAs($user)
            ->get('/history?module_id=' . $first->zeolite_module_id)
            ->assertStatus(200)
            ->assertViewHas('readings', function ($readings) use ($first, $second) {
                return $readings->contains('id', $first->id)
                    && !$readings->contains('id', $second->id);
            });
    }

    public function test_history_can_be_filtered_by_simulation_run(): void
    {
        $user = $this->analyst();

        $first = $this->createReading($user);
        $second = $this->createReading($user, 1000, 700);

        $this->actingAs($user)
            ->get('/history?run_id=' . $first->simulation_run_id)
            ->assertStatus(200)
            ->assertViewHas('readings', function ($readings) use ($first, $second) {
                return $readings->contains('id', $first->id)
                    && !$readings->contains('id', $second->id);
            });
    }

    public function test_history_can_be_filtered_by_date(): void
    {
        $user = $this->analyst();

        $recent = $this->createReading($user);
        $older = $this->createReading($user);

        $older->update([
            'recorded_at' => now()->subDays(10),
        ]);

        $date = now()->toDateString();

        $this->actingAs($user)
            ->get('/history?date_from=' . $date . '&date_to=' . $date)
            ->assertStatus(200)
            ->assertViewHas('readings', function ($readings) use ($recent, $older) {
                return $readings->contains('id', $recent->id)
                    && !$readings->contains('id', $older->id);
            });
    }

    public function test_users_cannot_view_other_users_readings(): void
    {
        $user = $this->analyst();
        $otherUser = $this->analyst();

        $own = $this->createReading($user);
        $other = $this->createReading($otherUser);

        $this->actingAs($user)
            ->get('/history')
            ->assertStatus(200)
            ->assertViewHas('readings', function ($readings) use ($own, $other) {
                return $readings->contains('id', $own->id)
                    && !$readings->contains('id', $other->id);
            });
    }

    public function test_historical_readings_can_be_exported(): void
    {
        $user = $this->analyst();

        $this->createReading($user, 812.34, 568.64);

        $response = $this->actingAs($user)
            ->get('/history/export');

        $response->assertStatus(200);

        $this->assertStringContainsString(
            'text/csv',
            $response->headers->get('Content-Type', '')
        );

        $this->assertStringContainsString(
            '.csv',
            $response->headers->get('Content-Disposition', '')
        );

        $csv = $response->streamedContent();

        $this->assertStringContainsString('812.34', $csv);
        $this->assertStringContainsString('568.64', $csv);
    }

    public function test_guest_cannot_access_history(): void
    {
        $this->get('/history')
            ->assertRedirect(route('login'));
    }
}