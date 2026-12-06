<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات Worker 5 — تدفقات شاملة (end-to-end) عبر الوحدات:
 * بوابة العميل → الوكيل → الحل → تقييم الرضا، وSLA، والتنبيهات، والإعدادات، والفلاتر.
 */
class EndToEndFlowTest extends TestCase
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

    protected function makeTicket(User $customer, array $overrides = []): Ticket
    {
        return app(TicketService::class)->createTicket(array_merge([
            'category_id' => $this->category->id,
            'subject' => 'لا أستطيع تسجيل الدخول',
            'priority' => 'normal',
            'body' => 'تفاصيل المشكلة هنا للاختبار.',
            'source' => 'portal',
        ], $overrides), $customer);
    }

    public function test_full_happy_path_create_reply_resolve_rate(): void
    {
        // 1) العميل ينشئ تذكرة من البوابة.
        $response = $this->actingAs($this->customer)->post('/portal/tickets', [
            'category_id' => $this->category->id,
            'subject' => 'تعذّر الدخول بعد تغيير كلمة المرور',
            'priority' => 'high',
            'body' => 'أدخلت بياناتي الصحيحة لكن يظهر خطأ في كل مرة.',
        ]);
        $response->assertRedirect();

        $ticket = Ticket::where('subject', 'تعذّر الدخول بعد تغيير كلمة المرور')->firstOrFail();
        $this->assertSame('open', $ticket->status);
        $this->assertNotNull($ticket->first_response_due_at);
        $this->assertNotNull($ticket->resolution_due_at);
        $this->assertSame(1, $ticket->replies()->count());

        // 2) المدير يسندها للوكيل → تنبيه للوكيل.
        $this->actingAs($this->admin)->post("/agent/tickets/{$ticket->id}/assign", [
            'agent_id' => $this->agent->id,
        ])->assertRedirect();
        $this->assertSame($this->agent->id, $ticket->fresh()->agent_id);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->agent->id,
            'type' => 'ticket_assigned',
            'link' => '/agent/tickets/'.$ticket->id,
        ]);

        // 3) الوكيل يرد → التذكرة قيد التنفيذ + أول استجابة + تنبيه للعميل.
        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'body' => 'أهلاً بك، جرّب إعادة تعيين كلمة المرور من صفحة الدخول.',
        ])->assertRedirect();

        $ticket = $ticket->fresh();
        $this->assertSame('in_progress', $ticket->status);
        $this->assertNotNull($ticket->first_response_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'agent_reply',
            'link' => '/portal/tickets/'.$ticket->id,
        ]);

        // 4) الوكيل يحلّها → resolved + resolved_at.
        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/status", [
            'status' => 'resolved',
        ])->assertRedirect();

        $ticket = $ticket->fresh();
        $this->assertSame('resolved', $ticket->status);
        $this->assertNotNull($ticket->resolved_at);

        // 5) العميل يقيّم رضاه (CSAT) مع تعليق.
        $this->actingAs($this->customer)->post("/portal/tickets/{$ticket->id}/rate", [
            'csat_rating' => 5,
            'csat_comment' => 'حل سريع وممتاز، شكراً.',
        ])->assertRedirect();

        $ticket = $ticket->fresh();
        $this->assertSame(5, $ticket->csat_rating);
        $this->assertSame('حل سريع وممتاز، شكراً.', $ticket->csat_comment);
    }

    public function test_sla_breach_notification_sent_once_even_after_second_run(): void
    {
        $ticket = $this->makeTicket($this->customer, ['priority' => 'high']);
        $ticket->update([
            'agent_id' => $this->agent->id,
            'first_response_due_at' => now()->subHours(3),
            'resolution_due_at' => now()->addDay(),
        ]);

        $this->artisan('sla:check')->assertExitCode(0);
        // تنبيه واحد لكل مستلم (مدير + وكيل مُسند) — لا تكرار في التشغيل الثاني.
        $firstRunCount = Notification::where('type', 'sla_breach')
            ->where('link', '/agent/tickets/'.$ticket->id)
            ->count();
        $this->assertSame(2, $firstRunCount);

        $this->artisan('sla:check')->assertExitCode(0);

        $ticket = $ticket->fresh();
        $this->assertTrue($ticket->sla_first_response_breached);
        $this->assertFalse($ticket->sla_resolution_breached);
        $this->assertSame($firstRunCount, Notification::where('type', 'sla_breach')
            ->where('link', '/agent/tickets/'.$ticket->id)
            ->count());
    }

    public function test_sla_check_skips_resolved_overdue_ticket(): void
    {
        $ticket = $this->makeTicket($this->customer);
        $ticket->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'first_response_due_at' => now()->subDay(),
            'resolution_due_at' => now()->subHours(2),
        ]);

        $this->artisan('sla:check')->assertExitCode(0);

        $ticket = $ticket->fresh();
        $this->assertFalse($ticket->sla_first_response_breached);
        $this->assertFalse($ticket->sla_resolution_breached);
        $this->assertSame(0, Notification::where('type', 'sla_breach')
            ->where('link', '/agent/tickets/'.$ticket->id)
            ->count());
    }

    public function test_kb_suggestion_box_hidden_for_unrelated_subject(): void
    {
        $response = $this->actingAs($this->customer)
            ->get('/portal/tickets/create?subject='.urlencode('موضوع غريب لا يطابق أي مقال'));

        $response->assertOk();
        $response->assertDontSee('مقالات قد تساعدك');
    }

    public function test_notification_created_on_assignment(): void
    {
        $ticket = $this->makeTicket($this->customer);

        $this->actingAs($this->admin)->post("/agent/tickets/{$ticket->id}/assign", [
            'agent_id' => $this->agent->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->agent->id,
            'type' => 'ticket_assigned',
            'link' => '/agent/tickets/'.$ticket->id,
        ]);
    }

    public function test_notification_created_on_agent_reply(): void
    {
        $ticket = $this->makeTicket($this->customer);

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'body' => 'نراجع مشكلتك الآن.',
        ])->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'agent_reply',
            'link' => '/portal/tickets/'.$ticket->id,
        ]);
    }

    public function test_internal_note_creates_no_customer_notification(): void
    {
        $ticket = $this->makeTicket($this->customer);

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/note", [
            'body' => 'ملاحظة داخلية: تحقق من سجلات الخادم.',
        ])->assertRedirect();

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $this->customer->id,
            'type' => 'agent_reply',
        ]);
        $this->assertSame(0, Notification::where('user_id', $this->customer->id)->count());
    }

    public function test_agent_reply_visible_to_customer_on_portal(): void
    {
        $ticket = $this->makeTicket($this->customer);

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/reply", [
            'body' => 'تم إصلاح المشكلة، جرّب الآن.',
        ])->assertRedirect();

        $this->actingAs($this->customer)->get("/portal/tickets/{$ticket->id}")
            ->assertOk()
            ->assertSee('تم إصلاح المشكلة، جرّب الآن.');
    }

    public function test_admin_settings_update_persists(): void
    {
        $this->actingAs($this->admin)->post('/admin/settings', [
            'company_name' => 'شركة براعة للتقنية — تجربة',
            'support_email' => 'support@example.test',
            'sla_first_response_high' => '45',
        ])->assertRedirect();

        $this->assertSame('شركة براعة للتقنية — تجربة', Setting::get('company_name'));
        $this->assertSame('support@example.test', Setting::get('support_email'));
        $this->assertSame('45', Setting::get('sla_first_response_high'));
        // إعدادات لم تُرسل تبقى كما هي.
        $this->assertSame('240', Setting::get('sla_first_response_normal'));
    }

    public function test_agent_cannot_update_settings(): void
    {
        $this->actingAs($this->agent)->post('/admin/settings', [
            'company_name' => 'محاولة تعديل',
        ])->assertForbidden();

        $this->assertNotSame('محاولة تعديل', Setting::get('company_name'));
    }

    public function test_ticket_list_combined_status_and_priority_filters(): void
    {
        $openHigh = $this->makeTicket($this->customer, ['subject' => 'مفتوحة عاجلة', 'priority' => 'high']);
        $openNormal = $this->makeTicket($this->customer, ['subject' => 'مفتوحة عادية', 'priority' => 'normal']);
        $this->makeTicket($this->customer, ['subject' => 'محلولة عاجلة', 'priority' => 'high'])
            ->update(['status' => 'resolved', 'resolved_at' => now()]);

        $response = $this->actingAs($this->agent)
            ->get('/agent/tickets?status=open&priority=high');

        $response->assertOk();
        $response->assertSee('مفتوحة عاجلة');
        $response->assertDontSee('مفتوحة عادية');
        $response->assertDontSee('محلولة عاجلة');
        $response->assertSee($openHigh->number);
        $response->assertDontSee($openNormal->number);
    }

    public function test_ticket_list_combined_status_category_and_search_filters(): void
    {
        $billing = Department::where('name', 'الفوترة والاشتراكات')->firstOrFail();
        $billingCategory = TicketCategory::where('department_id', $billing->id)->firstOrFail();

        $match = $this->makeTicket($this->customer, [
            'subject' => 'تم خصم مبلغ مرتين من بطاقتي',
            'category_id' => $billingCategory->id,
        ]);
        $other = $this->makeTicket($this->customer, [
            'subject' => 'تم خصم مبلغ مرتين من بطاقتي',
            'category_id' => $this->category->id,
        ]);

        $response = $this->actingAs($this->agent)
            ->get('/agent/tickets?status=open&category_id='.$billingCategory->id.'&search='.urlencode('خصم'));

        $response->assertOk();
        $response->assertSee($match->number);
        $response->assertDontSee($other->number);
    }

    public function test_portal_ticket_create_sets_sla_due_dates_from_policy(): void
    {
        $ticket = $this->makeTicket($this->customer, ['priority' => 'normal']);

        $this->assertSame(240, (int) $ticket->created_at->diffInMinutes($ticket->first_response_due_at));
        $this->assertSame(1440, (int) $ticket->created_at->diffInMinutes($ticket->resolution_due_at));
    }

    public function test_report_tickets_by_category_uses_names_not_ids(): void
    {
        $byCategory = app(\App\Services\ReportService::class)->ticketsByCategory();

        // لا مفاتيح رقمية (معرّفات) — كل مفتاح اسم تصنيف، والمجموع يساوي عدد التذاكر.
        foreach (array_keys($byCategory) as $key) {
            $this->assertIsString($key);
        }
        $this->assertSame(Ticket::count(), array_sum($byCategory));
        $this->assertArrayHasKey('مشكلة تقنية', $byCategory);
        $this->assertGreaterThan(0, $byCategory['مشكلة تقنية']);
    }

    public function test_reopen_resolved_and_closed_tickets(): void
    {
        $ticket = $this->makeTicket($this->customer);
        app(TicketService::class)->changeStatus($ticket->fresh(), 'resolved', $this->agent);
        $this->assertSame('resolved', $ticket->fresh()->status);

        // resolved → open (إعادة فتح).
        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/status", [
            'status' => 'open',
        ])->assertRedirect();
        $this->assertSame('open', $ticket->fresh()->status);

        // open → resolved → closed → open.
        app(TicketService::class)->changeStatus($ticket->fresh(), 'resolved', $this->agent);
        app(TicketService::class)->changeStatus($ticket->fresh(), 'closed', $this->agent);
        $this->assertSame('closed', $ticket->fresh()->status);

        $this->actingAs($this->agent)->post("/agent/tickets/{$ticket->id}/status", [
            'status' => 'open',
        ])->assertRedirect();
        $this->assertSame('open', $ticket->fresh()->status);
    }
}
