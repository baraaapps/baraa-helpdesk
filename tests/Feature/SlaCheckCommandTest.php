<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaCheckCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_sla_check_command_flags_overdue_ticket(): void
    {
        $department = Department::create(['name' => 'الدعم الفني']);
        $category = TicketCategory::create(['name' => 'مشكلة تقنية', 'department_id' => $department->id]);
        $customer = User::factory()->create(['role' => 'customer']);
        $agent = User::factory()->create(['role' => 'agent', 'department_id' => $department->id]);
        User::factory()->create(['role' => 'admin']);

        $ticket = Ticket::create([
            'number' => 'TKT-2026-0001',
            'customer_id' => $customer->id,
            'agent_id' => $agent->id,
            'department_id' => $department->id,
            'category_id' => $category->id,
            'subject' => 'تذكرة متأخرة',
            'priority' => 'high',
            'status' => 'open',
            'source' => 'portal',
            'first_response_due_at' => now()->subHours(3),
            'resolution_due_at' => now()->addDay(),
        ]);

        $this->artisan('sla:check')
            ->expectsOutputToContain('تم تمييز 1 تذكرة')
            ->assertExitCode(0);

        $ticket->refresh();
        $this->assertTrue($ticket->sla_first_response_breached);
        $this->assertFalse($ticket->sla_resolution_breached);
        $this->assertSame('urgent', $ticket->priority); // high → urgent
        $this->assertDatabaseHas('notifications', ['user_id' => $agent->id, 'type' => 'sla_breach']);
    }

    public function test_sla_check_command_reports_no_breaches_when_none(): void
    {
        $this->artisan('sla:check')
            ->expectsOutput('لا توجد تجاوزات SLA جديدة.')
            ->assertExitCode(0);

        $this->assertDatabaseCount('notifications', 0);
    }
}
