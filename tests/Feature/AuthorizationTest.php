<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthorizationTest extends TestCase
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

    private function analyst(): User
    {
        return User::factory()->create([
            'role' => 'laboratory_analyst',
        ]);
    }

    public function test_administrator_can_access_dashboard(): void
    {
        $this->actingAs($this->administrator())
            ->get('/dashboard')
            ->assertStatus(200);
    }

    public function test_analyst_can_access_dashboard(): void
    {
        $this->actingAs($this->analyst())
            ->get('/dashboard')
            ->assertStatus(200);
    }

    public function test_administrator_can_access_user_management(): void
    {
        $this->actingAs($this->administrator())
            ->get('/users')
            ->assertStatus(200);
    }

    public function test_analyst_cannot_access_user_management(): void
    {
        $this->actingAs($this->analyst())
            ->get('/users')
            ->assertStatus(403);
    }

    public function test_administrator_can_access_activity_logs(): void
    {
        $this->actingAs($this->administrator())
            ->get('/activity-logs')
            ->assertStatus(200);
    }

    public function test_analyst_cannot_access_activity_logs(): void
    {
        $this->actingAs($this->analyst())
            ->get('/activity-logs')
            ->assertStatus(403);
    }

    public function test_analyst_can_view_modules(): void
    {
        $this->actingAs($this->analyst())
            ->get('/modules')
            ->assertStatus(200);
    }

    public function test_analyst_cannot_create_modules(): void
    {
        $this->actingAs($this->analyst())
            ->postJson('/modules', [
                'module_code' => 'UNAUTHORIZED-001',
                'zeolite_type' => '13X',
                'initial_mass_g' => 500,
                'status' => 'available',
            ])
            ->assertStatus(403);

        $this->assertDatabaseMissing('zeolite_modules', [
            'module_code' => 'UNAUTHORIZED-001',
        ]);
    }

    public function test_analyst_can_view_calibration(): void
    {
        $this->actingAs($this->analyst())
            ->get('/calibration')
            ->assertStatus(200);
    }

    public function test_analyst_cannot_modify_calibration(): void
    {
        $this->actingAs($this->analyst())
            ->putJson('/calibration', [])
            ->assertStatus(403);
    }

    public function test_analyst_can_view_history(): void
    {
        $this->actingAs($this->analyst())
            ->get('/history')
            ->assertStatus(200);
    }

    public function test_guest_cannot_access_dashboard(): void
    {
        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }

    public function test_new_user_defaults_to_analyst(): void
    {
        $user = User::factory()->create();

        $this->assertSame(
            'laboratory_analyst',
            $user->fresh()->role
        );
    }
}