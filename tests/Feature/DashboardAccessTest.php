<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_without_dashboard_permission_is_sent_to_the_launcher(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertRedirect(route('launcher', absolute: false));
    }

    public function test_user_with_dashboard_permission_can_open_the_dashboard(): void
    {
        $user = User::factory()->create();
        $permission = Permission::firstOrCreate([
            'name' => 'dashboard.view',
            'guard_name' => 'web',
        ]);
        $user->givePermissionTo($permission);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }
}
