<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\ZeoliteModule;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ActivityLogTest extends TestCase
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

    private function administrator(): User
    {
        return User::factory()->create([
            'role' => 'administrator',
        ]);
    }

    private function moduleData(): array
    {
        return [
            'module_code' => 'TEST-' . uniqid(),
            'zeolite_type' => '13X',
            'initial_mass_g' => 500,
            'status' => 'available',
            'notes' => 'Activity logging test',
        ];
    }

    private function logCount(User $user): int
    {
        return DB::table('activity_logs')
            ->where('user_id', $user->id)
            ->count();
    }

    public function test_administrator_can_view_activity_logs(): void
    {
        $this->actingAs($this->administrator())
            ->get('/activity-logs')
            ->assertStatus(200);
    }

    public function test_analyst_cannot_view_activity_logs(): void
    {
        $analyst = User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);

        $this->actingAs($analyst)
            ->get('/activity-logs')
            ->assertStatus(403);
    }

    public function test_module_creation_is_logged(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin);

        $before = $this->logCount($admin);

        $this->post('/modules', $this->moduleData())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertGreaterThan(
            $before,
            $this->logCount($admin)
        );
    }

    public function test_module_update_is_logged(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin);

        $data = $this->moduleData();

        $module = ZeoliteModule::create($data);

        $before = $this->logCount($admin);

        $data['initial_mass_g'] = 600;
        $data['notes'] = 'Updated module';

        $this->put('/modules/' . $module->id, $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertGreaterThan(
            $before,
            $this->logCount($admin)
        );
    }

    public function test_module_deletion_is_logged(): void
    {
        $admin = $this->administrator();

        $this->actingAs($admin);

        $module = ZeoliteModule::create(
            $this->moduleData()
        );

        $before = $this->logCount($admin);

        $this->delete('/modules/' . $module->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('zeolite_modules', [
            'id' => $module->id,
        ]);

        $this->assertGreaterThan(
            $before,
            $this->logCount($admin)
        );
    }

    public function test_simulation_start_is_logged(): void
    {
        $user = User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);

        $this->actingAs($user);

        $module = ZeoliteModule::create(
            $this->moduleData()
        );

        $before = $this->logCount($user);

        $this->postJson('/simulation/start', [
            'zeolite_module_id' => $module->id,
            'scenario' => 'normal',
        ])->assertStatus(201);

        $this->assertGreaterThan(
            $before,
            $this->logCount($user)
        );
    }

    public function test_simulation_stop_is_logged(): void
    {
        $user = User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);

        $this->actingAs($user);

        $module = ZeoliteModule::create(
            $this->moduleData()
        );

        $response = $this->postJson('/simulation/start', [
            'zeolite_module_id' => $module->id,
            'scenario' => 'normal',
        ]);

        $response->assertStatus(201);

        $runId = $response->json('data.id');

        $this->assertNotNull($runId);

        $before = $this->logCount($user);

        $this->postJson('/simulation/stop', [
            'simulation_run_id' => $runId,
        ])->assertStatus(200);

        $this->assertGreaterThan(
            $before,
            $this->logCount($user)
        );
    }

    public function test_guest_cannot_access_activity_logs(): void
    {
        $this->get('/activity-logs')
            ->assertRedirect(route('login'));
    }
}