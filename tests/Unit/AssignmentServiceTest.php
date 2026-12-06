<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\AssignmentService;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Department $support;

    protected Department $billing;

    protected TicketCategory $category;

    protected User $customer;

    protected AssignmentService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->support = Department::create(['name' => 'الدعم الفني']);
        $this->billing = Department::create(['name' => 'الفوترة والاشتراكات']);
        $this->category = TicketCategory::create(['name' => 'مشكلة تقنية', 'department_id' => $this->support->id]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->service = new AssignmentService;
    }

    protected function makeTicket(): Ticket
    {
        return (new TicketService)->createTicket([
            'category_id' => $this->category->id,
            'subject' => 'تذكرة اختبار',
        ], $this->customer);
    }

    public function test_assign_agent_in_same_department(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'department_id' => $this->support->id]);
        $ticket = $this->makeTicket();

        $ticket = $this->service->assign($ticket, $agent);

        $this->assertSame($agent->id, $ticket->agent_id);
    }

    public function test_assign_agent_from_wrong_department_is_rejected(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'department_id' => $this->billing->id]);
        $ticket = $this->makeTicket();

        $this->expectException(\InvalidArgumentException::class);
        $this->service->assign($ticket, $agent);
    }

    public function test_assign_customer_is_rejected(): void
    {
        $ticket = $this->makeTicket();

        $this->expectException(\InvalidArgumentException::class);
        $this->service->assign($ticket, $this->customer);
    }

    public function test_admin_can_be_assigned_to_any_department(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $ticket = $this->makeTicket();

        $ticket = $this->service->assign($ticket, $admin);

        $this->assertSame($admin->id, $ticket->agent_id);
    }

    public function test_auto_assign_picks_least_loaded_agent(): void
    {
        $busy = User::factory()->create(['role' => 'agent', 'department_id' => $this->support->id]);
        $free = User::factory()->create(['role' => 'agent', 'department_id' => $this->support->id]);

        // وكيل مشغول بتذكرتين مفتوحتين، والآخر بلا تذاكر.
        foreach (range(1, 2) as $i) {
            $t = $this->makeTicket();
            $this->service->assign($t, $busy);
        }

        $ticket = $this->makeTicket();
        $assigned = $this->service->autoAssign($ticket);

        $this->assertNotNull($assigned);
        $this->assertSame($free->id, $assigned->agent_id);
    }

    public function test_auto_assign_returns_null_when_no_agents_in_department(): void
    {
        $ticket = $this->makeTicket();

        $this->assertNull($this->service->autoAssign($ticket));
    }

    public function test_workload_counts_by_status(): void
    {
        $agent = User::factory()->create(['role' => 'agent', 'department_id' => $this->support->id]);
        $tickets = new TicketService;

        $t1 = $this->makeTicket();
        $t2 = $this->makeTicket();
        $t3 = $this->makeTicket();
        $this->service->assign($t1, $agent);
        $this->service->assign($t2, $agent);
        $this->service->assign($t3, $agent);
        $tickets->changeStatus($t2, 'resolved', $agent);

        $workload = $this->service->workload($agent);

        $this->assertSame(3, $workload['total']);
        $this->assertSame(2, $workload['open']);
        $this->assertSame(1, $workload['resolved']);
        $this->assertSame(0, $workload['closed']);
    }
}
