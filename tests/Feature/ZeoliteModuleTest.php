<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ZeoliteModule;
use App\Models\SimulationRun;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ZeoliteModuleTest extends TestCase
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

        $admin = User::factory()->create([
            'role' => 'administrator',
        ]);

        $this->actingAs($admin);
    }

    protected function tearDown(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    private function moduleData(): array
    {
        return [
            'module_code' => 'TEST-' . uniqid(),
            'zeolite_type' => '13X',
            'initial_mass_g' => 500,
            'status' => 'available',
            'notes' => 'PHPUnit test module',
        ];
    }

    public function test_module_page_can_be_accessed(): void
    {
        $this->get('/modules')
            ->assertStatus(200);
    }

    public function test_zeolite_module_can_be_created(): void
    {
        $data = $this->moduleData();

        $this->post('/modules', $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('zeolite_modules', [
            'module_code' => $data['module_code'],
            'zeolite_type' => '13X',
            'initial_mass_g' => 500,
        ]);
    }

    public function test_zeolite_module_can_be_updated(): void
    {
        $module = ZeoliteModule::create(
            $this->moduleData()
        );

        $data = $this->moduleData();

        $data['module_code'] = $module->module_code;
        $data['initial_mass_g'] = 600;
        $data['notes'] = 'Updated test module';

        $this->put('/modules/' . $module->id, $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('zeolite_modules', [
            'id' => $module->id,
            'initial_mass_g' => 600,
            'notes' => 'Updated test module',
        ]);
    }

    public function test_unused_module_can_be_deleted(): void
    {
        $module = ZeoliteModule::create(
            $this->moduleData()
        );

        $this->delete('/modules/' . $module->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('zeolite_modules', [
            'id' => $module->id,
        ]);
    }

    public function test_duplicate_module_code_is_rejected(): void
    {
        $data = $this->moduleData();

        ZeoliteModule::create($data);

        $this->postJson('/modules', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('module_code');
    }

    public function test_invalid_module_mass_is_rejected(): void
    {
        $data = $this->moduleData();

        $data['initial_mass_g'] = -500;

        $this->postJson('/modules', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('initial_mass_g');
    }

    public function test_invalid_zeolite_type_is_rejected(): void
    {
        $data = $this->moduleData();

        $data['zeolite_type'] = 'INVALID';

        $this->postJson('/modules', $data)
            ->assertStatus(422)
            ->assertJsonValidationErrors('zeolite_type');
    }

    public function test_used_module_cannot_be_deleted(): void
    {
        $module = ZeoliteModule::create(
            $this->moduleData()
        );

        $run = SimulationRun::create([
            'user_id' => auth()->id(),
            'zeolite_module_id' => $module->id,
            'run_name' => 'Module Protection Test',
            'scenario' => 'normal',
            'status' => 'stopped',
            'interval_seconds' => 5,
            'started_at' => now()->subMinute(),
            'ended_at' => now(),
        ]);

        $this->delete('/modules/' . $module->id)
            ->assertRedirect();

        $this->assertDatabaseHas('zeolite_modules', [
            'id' => $module->id,
        ]);

        $this->assertDatabaseHas('simulation_runs', [
            'id' => $run->id,
            'zeolite_module_id' => $module->id,
        ]);
    }
}