<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketServiceTest extends TestCase
{
    use RefreshDatabase;

    protected Department $department;

    protected TicketCategory $category;

    protected User $customer;

    protected User $agent;

    protected TicketService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::create(['name' => 'الدعم الفني']);
        $this->category = TicketCategory::create(['name' => 'مشكلة تقنية', 'department_id' => $this->department->id]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->agent = User::factory()->create(['role' => 'agent', 'department_id' => $this->department->id]);
        $this->service = new TicketService;
    }

    protected function makeTicket(array $overrides = []): Ticket
    {
        return $this->service->createTicket(array_merge([
            'category_id' => $this->category->id,
            'subject' => 'تذكرة اختبار',
        ], $overrides), $this->customer);
    }

    public function test_ticket_number_format_is_sequential(): void
    {
        $first = $this->makeTicket();
        $second = $this->makeTicket();

        $this->assertMatchesRegularExpression('/^TKT-\d{4}-\d{4}$/', $first->number);
        $this->assertSame('TKT-'.now()->year.'-0001', $first->number);
        $this->assertSame('TKT-'.now()->year.'-0002', $second->number);
    }

    public function test_create_ticket_auto_assigns_department_from_category_and_sla_due_dates(): void
    {
        $ticket = $this->makeTicket(['priority' => 'high']);

        $this->assertSame($this->department->id, $ticket->department_id);
        $this->assertSame('open', $ticket->status);
        $this->assertNotNull($ticket->first_response_due_at);
        $this->assertNotNull($ticket->resolution_due_at);
        // high: 60 دقيقة أول استجابة، 480 دقيقة حل (قيم افتراضية من Setting)
        $this->assertEquals(60, $ticket->created_at->diffInMinutes($ticket->first_response_due_at));
        $this->assertEquals(480, $ticket->created_at->diffInMinutes($ticket->resolution_due_at));
    }

    public function test_valid_status_transitions(): void
    {
        $ticket = $this->makeTicket();

        $ticket = $this->service->changeStatus($ticket, 'in_progress', $this->agent);
        $this->assertSame('in_progress', $ticket->status);

        $ticket = $this->service->changeStatus($ticket, 'waiting', $this->agent);
        $this->assertSame('waiting', $ticket->status);

        $ticket = $this->service->changeStatus($ticket, 'resolved', $this->agent);
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        $ticket = $this->service->changeStatus($ticket, 'closed', $this->agent);
        $this->assertSame('closed', $ticket->status);
        $this->assertNotNull($ticket->closed_at);
    }

    public function test_invalid_status_transitions_throw(): void
    {
        $ticket = $this->makeTicket();

        $this->expectException(\InvalidArgumentException::class);
        $this->service->changeStatus($ticket, 'closed', $this->agent);
    }

    public function test_in_progress_cannot_go_back_to_open_directly(): void
    {
        $ticket = $this->makeTicket();
        $ticket = $this->service->changeStatus($ticket, 'in_progress', $this->agent);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->changeStatus($ticket, 'open', $this->agent);
    }

    public function test_reopen_resolved_ticket_clears_resolved_at(): void
    {
        $ticket = $this->makeTicket();
        $ticket = $this->service->changeStatus($ticket, 'resolved', $this->agent);
        $this->assertNotNull($ticket->resolved_at);

        $ticket = $this->service->changeStatus($ticket, 'open', $this->agent);

        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->resolved_at);
    }

    public function test_reopen_closed_ticket_clears_timestamps(): void
    {
        $ticket = $this->makeTicket();
        $ticket = $this->service->changeStatus($ticket, 'resolved', $this->agent);
        $ticket = $this->service->changeStatus($ticket, 'closed', $this->agent);

        $ticket = $this->service->changeStatus($ticket, 'open', $this->agent);

        $this->assertSame('open', $ticket->status);
        $this->assertNull($ticket->resolved_at);
        $this->assertNull($ticket->closed_at);
    }

    public function test_first_agent_reply_sets_first_response_and_moves_to_in_progress(): void
    {
        $ticket = $this->makeTicket();

        $reply = $this->service->addReply($ticket, $this->agent, 'نعمل على حل المشكلة.');

        $this->assertTrue($reply->is_first_response);
        $this->assertFalse($reply->is_internal);
        $this->assertNotNull($ticket->fresh()->first_response_at);
        $this->assertSame('in_progress', $ticket->fresh()->status);
    }

    public function test_second_agent_reply_is_not_first_response(): void
    {
        $ticket = $this->makeTicket();
        $this->service->addReply($ticket, $this->agent, 'الرد الأول.');
        $second = $this->service->addReply($ticket->fresh(), $this->agent, 'الرد الثاني.');

        $this->assertFalse($second->is_first_response);
    }

    public function test_customer_reply_moves_waiting_ticket_to_open(): void
    {
        $ticket = $this->makeTicket();
        $ticket = $this->service->changeStatus($ticket, 'in_progress', $this->agent);
        $ticket = $this->service->changeStatus($ticket, 'waiting', $this->agent);

        $this->service->addReply($ticket, $this->customer, 'أرسلت التفاصيل المطلوبة.');

        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_internal_note_does_not_change_status_or_first_response(): void
    {
        $ticket = $this->makeTicket();

        $note = $this->service->addReply($ticket, $this->agent, 'ملاحظة للفريق فقط.', true);

        $this->assertTrue($note->is_internal);
        $this->assertFalse($note->is_first_response);
        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertNull($ticket->fresh()->first_response_at);
    }

    public function test_open_and_overdue_scopes(): void
    {
        $open = $this->makeTicket();
        $resolved = $this->makeTicket();
        $this->service->changeStatus($resolved, 'resolved', $this->agent);

        $overdue = $this->makeTicket();
        $overdue->update(['resolution_due_at' => now()->subHour()]);

        $this->assertCount(2, Ticket::open()->get());
        $this->assertTrue(Ticket::overdue()->where('id', $overdue->id)->exists());
        $this->assertFalse(Ticket::overdue()->where('id', $resolved->id)->exists());
        $this->assertTrue($open->fresh()->isOverdue() === false);
        $this->assertTrue($overdue->fresh()->isOverdue());
    }

    public function test_status_and_priority_labels_are_arabic(): void
    {
        $ticket = $this->makeTicket(['priority' => 'urgent']);

        $this->assertSame('مفتوحة', $ticket->statusLabel());
        $this->assertSame('عاجلة', $ticket->priorityLabel());
    }
}
