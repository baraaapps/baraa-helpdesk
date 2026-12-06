<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_returns_200(): void
    {
        $this->get('/login')->assertStatus(200)->assertSee('تسجيل الدخول');
    }

    public function test_register_page_returns_200(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('إنشاء حساب');
    }

    public function test_admin_login_redirects_to_agent_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect('/agent');

        $this->assertAuthenticatedAs($admin);
    }

    public function test_agent_login_redirects_to_agent_dashboard(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);

        $this->post('/login', [
            'email' => $agent->email,
            'password' => 'password',
        ])->assertRedirect('/agent');
    }

    public function test_customer_login_redirects_to_portal(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->post('/login', [
            'email' => $customer->email,
            'password' => 'password',
        ])->assertRedirect('/portal');
    }

    public function test_login_with_wrong_password_fails(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_registration_creates_customer_role(): void
    {
        $this->post('/register', [
            'name' => 'عميل جديد',
            'email' => 'new@baraaapps.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/portal');

        $user = User::where('email', 'new@baraaapps.com')->firstOrFail();
        $this->assertSame('customer', $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_logout_redirects_home(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }
}
