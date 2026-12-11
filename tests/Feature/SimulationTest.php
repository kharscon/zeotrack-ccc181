<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ZeoliteModule;
use App\Models\SimulationRun;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SimulationTest extends TestCase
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

    private function prepareSimulation(): array
    {
        $user = User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);

        $this->actingAs($user);

        $module = ZeoliteModule::create([
            'module_code' => 'TEST-' . uniqid(),
            'zeolite_type' => '13X',
            'initial_mass_g' => 500,
            'status' => 'available',
        ]);

        return [$user, $module];
    }

    public function test_simulation_can_be_started(): void
    {
        [$user, $module] = $this->prepareSimulation();

        $this->postJson('/simulation/start', [
            'zeolite_module_id' => $module->id,
            'scenario' => 'normal',
        ])->assertStatus(201);

        $this->assertDatabaseHas('simulation_runs', [
            'user_id' => $user->id,
            'zeolite_module_id' => $module->id,
            'scenario' => 'normal',
            'status' => 'running',
            'interval_seconds' => 5,
        ]);
    }

    public function test_simulation_can_be_stopped(): void
    {
        [$user, $module] = $this->prepareSimulation();

        $run = SimulationRun::create([
            'user_id' => $user->id,
            'zeolite_module_id' => $module->id,
            'run_name' => 'Test Simulation',
            'scenario' => 'normal',
            'status' => 'running',
            'interval_seconds' => 5,
            'started_at' => now(),
        ]);

        $this->postJson('/simulation/stop', [
            'simulation_run_id' => $run->id,
        ])->assertStatus(200);

        $this->assertDatabaseHas('simulation_runs', [
            'id' => $run->id,
            'status' => 'stopped',
        ]);

        $this->assertNotNull(
            $run->fresh()->ended_at
        );
    }

    public function test_invalid_scenario_is_rejected(): void
    {
        [$user, $module] = $this->prepareSimulation();

        $this->postJson('/simulation/start', [
            'zeolite_module_id' => $module->id,
            'scenario' => 'invalid_scenario',
        ])->assertStatus(422)
          ->assertJsonValidationErrors('scenario');
    }

    public function test_invalid_module_is_rejected(): void
    {
        [$user, $module] = $this->prepareSimulation();

        $this->postJson('/simulation/start', [
            'zeolite_module_id' => 999999999,
            'scenario' => 'normal',
        ])->assertStatus(422)
          ->assertJsonValidationErrors('zeolite_module_id');
    }

    public function test_unauthenticated_user_cannot_start_simulation(): void
    {
        $this->postJson('/simulation/start', [])
            ->assertStatus(401);
    }

    public function test_running_simulation_status_can_be_retrieved(): void
    {
        [$user, $module] = $this->prepareSimulation();

        $this->postJson('/simulation/start', [
            'zeolite_module_id' => $module->id,
            'scenario' => 'normal',
        ])->assertStatus(201);

        $this->getJson('/simulation/status')
            ->assertStatus(200)
            ->assertJson([
                'running' => true,
            ]);
    }
}