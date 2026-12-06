<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_opening_admin(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_customer_cannot_open_admin_pages(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/admin/users')->assertForbidden();
        $this->actingAs($customer)->get('/admin/settings')->assertForbidden();
        $this->actingAs($customer)->get('/admin/departments')->assertForbidden();
    }

    public function test_agent_cannot_open_admin_pages(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);

        $this->actingAs($agent)->get('/admin/users')->assertForbidden();
        $this->actingAs($agent)->get('/admin/settings')->assertForbidden();
    }

    public function test_admin_can_open_admin_pages(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/settings')->assertOk();
        $this->actingAs($admin)->get('/admin/departments')->assertOk();
        $this->actingAs($admin)->get('/admin/categories')->assertOk();
    }

    public function test_admin_root_redirects_to_agent(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin')->assertRedirect('/agent');
    }

    public function test_role_change_updates_user(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($admin)
            ->post("/admin/users/{$customer->id}/role", ['role' => 'agent'])
            ->assertRedirect();

        $this->assertSame('agent', $customer->fresh()->role);
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post("/admin/users/{$admin->id}/role", ['role' => 'customer'])
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);
    }
}
