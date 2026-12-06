<?php

namespace Tests\Feature;

use App\Models\Macro;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AgentTicketsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $agent;

    protected User $customer;

    protected TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);

        $this->admin = User::where('email', 'admin@baraaapps.com')->firstOrFail();
        $this->agent = User::where('email', 'agent@baraaapps.com')->firstOrFail();
        $this->customer = User::where('email', 'customer@baraaapps.com')->firstOrFail();
        $this->category = TicketCategory::where('name', 'مشكلة تقنية')->firstOrFail();
    }

    protected function makeTicket(array $overrides = []): Ticket
    {
        return (new TicketService)->createTicket(array_merge([
            'category_id' => $this->category->id,
            'subject' => 'تذكرة اختبار للوكيل',
        ], $overrides), $this->customer);
    }

    public function test_guest_is_redirected_to_login_from_agent_pages(): void
    {
        $this->get('/agent')->assertRedirect('/login');
        $this->get('/agent/tickets')->assertRedirect('/login');
    }

    public function test_customer_cannot_open_agent_pages(): void
    {
        $this->actingAs($this->customer)->get('/agent')->assertForbidden();
        $this->actingAs($this->customer)->get('/agent/tickets')->assertForbidden();
    }

    public function test_admin_dashboard_returns_200_with_kpis(): void
    {
        $this->makeTicket();

        $response = $this->actingAs($this->admin)->get('/agent');

        $response->assertOk();
        $response->assertSee('لوحة تحكم الوكيل');
        $response->assertSee('تذاكر مفتوحة');
    }

    public function test_agent_tickets_list_returns_200(): void
    {
        $this->makeTicket();

        $this->actingAs($this->agent)->get('/agent/tickets')
            ->assertOk()
            ->assertSee('تذكرة اختبار للوكيل');
    }

    public function test_ticket_list_filters_by_status_and_search(): void
    {
        $open = $this->makeTicket(['subject' => 'مشكلة دخول']);
        $resolved = $this->makeTicket(['subject' => 'مشكلة فاتورة']);
        (new TicketService)->changeStatus($resolved, 'resolved', $this->agent);

        $this->actingAs($this->agent)->get('/agent/tickets?status=resolved')
            ->assertOk()
            ->assertSee('مشكلة فاتورة')
            ->assertDontSee('مشكلة دخول');

        $this->actingAs($this->agent)->get('/agent/tickets?search='.$open->number)
            ->assertOk()
            ->assertSee('مشكلة دخول')
            ->assertDontSee('مشكلة فاتورة');
    }

    public function test_ticket_list_filters_by_priority_and_agent(): void
    {
        $urgent = $this->makeTicket(['subject' => 'موضوع عاجل جداً', 'priority' => 'urgent', 'agent_id' => $this->agent->id]);
        $this->makeTicket(['subject' => 'موضوع عادي جداً', 'priority' => 'low']);

        $this->actingAs($this->agent)->get('/agent/tickets?priority=urgent')
            ->assertOk()
            ->assertSee('موضوع عاجل جداً')
            ->assertDontSee('موضوع عادي جداً');

        $this->actingAs($this->agent)->get('/agent/tickets?agent_id=unassigned')
            ->assertOk()
            ->assertSee('موضوع عادي جداً')
            ->assertDontSee('موضوع عاجل جداً');

        $this->actingAs($this->agent)->get('/agent/tickets?agent_id='.$this->agent->id)
            ->assertOk()
            ->assertSee('موضوع عاجل جداً')
            ->assertDontSee('موضوع عادي جداً');
    }

    public function test_agent_can_create_ticket_for_customer(): void
    {
        $response = $this->actingAs($this->agent)->post('/agent/tickets/create', [
            'customer_id' => $this->customer->id,
            'category_id' => $this->category->id,
            'subject' => 'تذكرة أنشأها الوكيل',
            'priority' => 'high',
            'body' => 'اتصل العميل هاتفياً وأبلغ عن المشكلة.',
        ]);

        $ticket = Ticket::where('subject', 'تذكرة أنشأها الوكيل')->firstOrFail();

        $response->assertRedirect(route('agent.tickets.show', $ticket));
        $this->assertSame('agent', $ticket->source);
        $this->assertSame('high', $ticket->priority);
        $this->assertSame('اتصل العميل هاتفياً وأبلغ عن المشكلة.', $ticket->replies()->first()->body);
    }

    public function test_agent_reply_moves_ticket_to_in_progress_and_sets_first_response(): void
    {
        $ticket = $this->makeTicket();

        $response = $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'body' => 'نعمل على حل المشكلة الآن.',
        ]);

        $response->assertRedirect();
        $ticket = $ticket->fresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertNotNull($ticket->first_response_at);
        $this->assertTrue($ticket->replies()->first()->is_first_response);
    }

    public function test_internal_note_is_separated_from_public_replies(): void
    {
        $ticket = $this->makeTicket();
        (new TicketService)->addReply($ticket, $this->agent, 'رد عام للعميل.');
        (new TicketService)->addReply($ticket->fresh(), $this->agent, 'ملاحظة سرية للفريق.', true);

        $ticket = $ticket->fresh();

        $this->assertCount(1, $ticket->publicReplies);
        $this->assertCount(1, $ticket->internalNotes);
        $this->assertSame('ملاحظة سرية للفريق.', $ticket->internalNotes->first()->body);
        $this->assertSame('رد عام للعميل.', $ticket->publicReplies->first()->body);

        // صفحة الوكيل تعرض الملاحظة الداخلية مميزة بأنها لا تظهر للعميل.
        $this->actingAs($this->agent)->get("/agent/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('ملاحظة داخلية (لا تظهر للعميل)')
            ->assertSee('ملاحظة سرية للفريق.');
    }

    public function test_reply_with_macro_uses_macro_body_and_increments_usage(): void
    {
        $macro = Macro::create([
            'title' => 'تحية',
            'body' => 'شكراً لتواصلك معنا، نعمل على طلبك.',
            'created_by' => $this->admin->id,
        ]);
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'macro_id' => $macro->id,
        ])->assertRedirect();

        $this->assertSame('شكراً لتواصلك معنا، نعمل على طلبك.', $ticket->fresh()->replies()->first()->body);
        $this->assertSame(1, $macro->fresh()->usage_count);
    }

    public function test_attachment_upload_is_stored_and_linked_to_reply(): void
    {
        Storage::fake('public');
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'body' => 'أرفقت لك الحل.',
            'attachment' => UploadedFile::fake()->create('solution.txt', 10, 'text/plain'),
        ])->assertRedirect();

        $attachment = $ticket->fresh()->attachments()->first();
        $this->assertNotNull($attachment);
        $this->assertSame('solution.txt', $attachment->original_name);
        Storage::disk('public')->assertExists($attachment->path);
    }

    public function test_attachment_with_disallowed_type_is_rejected(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'body' => 'رد مع مرفق غير مسموح.',
            'attachment' => UploadedFile::fake()->create('malware.exe', 10, 'application/octet-stream'),
        ])->assertSessionHasErrors('attachment');

        $this->assertSame(0, $ticket->fresh()->attachments()->count());
    }

    public function test_status_change_rejects_invalid_transition(): void
    {
        $ticket = $this->makeTicket();

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/status", [
            'status' => 'closed',
        ])->assertSessionHas('error');

        $this->assertSame('open', $ticket->fresh()->status);
    }

    public function test_assign_rejects_agent_from_wrong_department(): void
    {
        $billingAgent = User::where('email', 'agent2@baraaapps.com')->firstOrFail();
        $ticket = $this->makeTicket();

        $this->actingAs($this->admin)->post("/agent/tickets/{$ticket->id}/assign", [
            'agent_id' => $billingAgent->id,
        ])->assertSessionHas('error');

        $this->assertNull($ticket->fresh()->agent_id);
    }

    public function test_macros_crud(): void
    {
        // إنشاء
        $this->actingAs($this->admin)->post('/agent/macros', [
            'title' => 'رد تجريبي',
            'body' => 'نص الرد التجريبي.',
        ])->assertRedirect();
        $macro = Macro::where('title', 'رد تجريبي')->firstOrFail();

        // عرض القائمة
        $this->actingAs($this->admin)->get('/agent/macros')->assertOk()->assertSee('رد تجريبي');

        // تحديث
        $this->actingAs($this->admin)->put("/agent/macros/{$macro->id}", [
            'title' => 'رد تجريبي محدّث',
            'body' => 'نص محدّث.',
        ])->assertRedirect();
        $this->assertSame('رد تجريبي محدّث', $macro->fresh()->title);

        // حذف
        $this->actingAs($this->admin)->delete("/agent/macros/{$macro->id}")->assertRedirect();
        $this->assertNull(Macro::find($macro->id));
    }
}
