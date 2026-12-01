<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgentPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'agent', 'guard_name' => 'web']);
    }

    public function test_admin_can_open_portal_management_from_the_launcher(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/portals')
            ->assertOk();
    }

    public function test_admin_cannot_open_the_agent_facing_dashboard(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->actingAs($admin)
            ->get('/agent-portal')
            ->assertForbidden();
    }

    public function test_agent_can_open_their_portal(): void
    {
        $agent = User::factory()->create();
        $agent->assignRole('agent');

        $this->actingAs($agent)
            ->get('/agent-portal')
            ->assertOk();
    }

    public function test_unprivileged_user_cannot_open_the_agent_portal(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/agent-portal')
            ->assertForbidden();
    }
}
