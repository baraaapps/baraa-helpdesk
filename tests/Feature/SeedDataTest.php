<?php

namespace Tests\Feature;

use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeds_four_departments(): void
    {
        $this->assertDatabaseCount('departments', 4);
        $this->assertDatabaseHas('departments', ['name' => 'الدعم الفني']);
        $this->assertDatabaseHas('departments', ['name' => 'الفوترة والاشتراكات']);
        $this->assertDatabaseHas('departments', ['name' => 'المبيعات']);
        $this->assertDatabaseHas('departments', ['name' => 'الحسابات']);
    }

    public function test_seeds_six_ticket_categories_linked_to_departments(): void
    {
        $this->assertDatabaseCount('ticket_categories', 6);
        $this->assertDatabaseHas('ticket_categories', ['name' => 'مشكلة تقنية']);
        $this->assertDatabaseHas('ticket_categories', ['name' => 'طلب استرداد']);
        $this->assertDatabaseHas('ticket_categories', ['name' => 'طلب ميزة جديدة']);
    }

    public function test_seeds_demo_users_with_roles(): void
    {
        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseHas('users', ['email' => 'admin@baraaapps.com', 'role' => 'admin']);
        $this->assertDatabaseHas('users', ['email' => 'agent@baraaapps.com', 'role' => 'agent']);
        $this->assertDatabaseHas('users', ['email' => 'agent2@baraaapps.com', 'role' => 'agent']);
        $this->assertDatabaseHas('users', ['email' => 'customer@baraaapps.com', 'role' => 'customer']);
        $this->assertDatabaseHas('users', ['email' => 'customer2@baraaapps.com', 'role' => 'customer']);
        $this->assertDatabaseHas('users', ['email' => 'sales@baraaapps.com', 'role' => 'agent']);
    }

    public function test_setting_get_returns_seeded_values_and_default(): void
    {
        $this->assertSame('شركة براعة للتقنية', Setting::get('company_name'));
        $this->assertSame('240', Setting::get('sla_first_response_normal'));
        $this->assertSame('30', Setting::get('sla_first_response_urgent'));
        $this->assertSame('1440', Setting::get('sla_resolution_normal'));
        $this->assertSame('09:00', Setting::get('working_hours_start'));
        $this->assertSame('1', Setting::get('csat_enabled'));
        $this->assertNull(Setting::get('missing_key'));
        $this->assertSame('fallback', Setting::get('missing_key', 'fallback'));
    }

    public function test_setting_set_updates_value(): void
    {
        Setting::set('company_name', 'شركة تجريبية');

        $this->assertSame('شركة تجريبية', Setting::get('company_name'));
    }
}
