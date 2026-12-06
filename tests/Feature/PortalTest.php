<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\TicketService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalTest extends TestCase
{
    use RefreshDatabase;

    protected User $customerA;
    protected User $customerB;
    protected TicketCategory $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->customerA = User::where('email', 'customer@baraaapps.com')->firstOrFail();
        $this->customerB = User::where('email', 'customer2@baraaapps.com')->firstOrFail();
        $this->category = TicketCategory::firstOrFail();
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

    public function test_portal_redirects_guests_to_login(): void
    {
        $this->get('/portal')->assertRedirect(route('login'));
    }

    public function test_portal_index_lists_own_tickets_only(): void
    {
        $mine = $this->makeTicket($this->customerA, ['subject' => 'تذكرتي الخاصة']);
        $this->makeTicket($this->customerB, ['subject' => 'تذكرة عميل آخر']);

        $response = $this->actingAs($this->customerA)->get('/portal');

        $response->assertOk();
        $response->assertSee('تذكرتي الخاصة');
        $response->assertDontSee('تذكرة عميل آخر');
        $response->assertSee($mine->number);
    }

    public function test_portal_create_page_shows_kb_suggestions_for_subject(): void
    {
        $this->seed(\Database\Seeders\KbSeeder::class);

        $response = $this->actingAs($this->customerA)
            ->get('/portal/tickets/create?subject='.urlencode('نسيت كلمة المرور'));

        $response->assertOk();
        $response->assertSee('قد تجد إجابتك في هذه المقالات');
        $response->assertSee('تغيير كلمة المرور');
    }

    public function test_portal_store_creates_ticket_via_ticket_service(): void
    {
        $response = $this->actingAs($this->customerA)->post('/portal/tickets', [
            'category_id' => $this->category->id,
            'subject' => 'مشكلة في الفاتورة',
            'priority' => 'high',
            'body' => 'تم خصم مبلغ مرتين من بطاقتي هذا الشهر.',
        ]);

        $ticket = Ticket::where('subject', 'مشكلة في الفاتورة')->firstOrFail();
        $this->assertMatchesRegularExpression('/^TKT-\d{4}-\d{4}$/', $ticket->number);
        $this->assertSame('portal', $ticket->source);
        $this->assertSame('high', $ticket->priority);
        $this->assertSame($this->customerA->id, $ticket->customer_id);
        $this->assertNotNull($ticket->first_response_due_at);
        // نص الرسالة الأولى يُحفظ كردّ عام
        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id' => $ticket->id,
            'is_internal' => false,
            'body' => 'تم خصم مبلغ مرتين من بطاقتي هذا الشهر.',
        ]);

        $response->assertRedirect(route('portal.tickets.show', $ticket));
    }

    public function test_portal_show_own_ticket_ok_other_customer_forbidden(): void
    {
        $ticket = $this->makeTicket($this->customerA);

        $this->actingAs($this->customerA)
            ->get(route('portal.tickets.show', $ticket))
            ->assertOk();

        $this->actingAs($this->customerB)
            ->get(route('portal.tickets.show', $ticket))
            ->assertForbidden();
    }

    public function test_portal_show_hides_internal_notes(): void
    {
        $ticket = $this->makeTicket($this->customerA);
        $agent = User::where('email', 'agent@baraaapps.com')->firstOrFail();

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'body' => 'ملاحظة داخلية سرية للوكلاء فقط',
            'is_internal' => true,
        ]);
        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $agent->id,
            'body' => 'رد عام للعميل: نعمل على حل مشكلتك',
            'is_internal' => false,
        ]);

        $response = $this->actingAs($this->customerA)
            ->get(route('portal.tickets.show', $ticket));

        $response->assertOk();
        $response->assertSee('رد عام للعميل');
        $response->assertDontSee('ملاحظة داخلية سرية');
    }

    public function test_portal_reply_moves_waiting_to_open(): void
    {
        $ticket = $this->makeTicket($this->customerA);
        $ticket->update(['status' => 'waiting']);

        $response = $this->actingAs($this->customerA)->post(
            route('portal.tickets.reply', $ticket),
            ['body' => 'أرسلت لكم التفاصيل المطلوبة.']
        );

        $response->assertRedirect(route('portal.tickets.show', $ticket));
        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id' => $ticket->id,
            'body' => 'أرسلت لكم التفاصيل المطلوبة.',
            'is_internal' => false,
        ]);
    }

    public function test_portal_reply_forbidden_for_other_customer(): void
    {
        $ticket = $this->makeTicket($this->customerA);

        $this->actingAs($this->customerB)->post(
            route('portal.tickets.reply', $ticket),
            ['body' => 'رد غير مصرّح به.']
        )->assertForbidden();
    }

    public function test_csat_rating_only_when_resolved_and_once(): void
    {
        $ticket = $this->makeTicket($this->customerA);

        // تذكرة مفتوحة — لا يمكن تقييمها
        $this->actingAs($this->customerA)->post(route('portal.tickets.rate', $ticket), [
            'csat_rating' => 5,
        ])->assertRedirect(route('portal.tickets.show', $ticket));
        $this->assertNull($ticket->fresh()->csat_rating);

        // بعد الحل — التقييم ينجح
        $ticket->update(['status' => 'resolved']);
        $this->actingAs($this->customerA)->post(route('portal.tickets.rate', $ticket), [
            'csat_rating' => 4,
            'csat_comment' => 'خدمة جيدة وسريعة.',
        ])->assertRedirect(route('portal.tickets.show', $ticket));

        $ticket->refresh();
        $this->assertSame(4, $ticket->csat_rating);
        $this->assertSame('خدمة جيدة وسريعة.', $ticket->csat_comment);

        // تقييم ثانٍ مرفوض
        $this->actingAs($this->customerA)->post(route('portal.tickets.rate', $ticket), [
            'csat_rating' => 1,
        ])->assertRedirect(route('portal.tickets.show', $ticket));
        $this->assertSame(4, $ticket->fresh()->csat_rating);
    }

    public function test_csat_rating_validation_rejects_out_of_range(): void
    {
        $ticket = $this->makeTicket($this->customerA);
        $ticket->update(['status' => 'resolved']);

        $this->actingAs($this->customerA)->post(route('portal.tickets.rate', $ticket), [
            'csat_rating' => 9,
        ])->assertSessionHasErrors('csat_rating');
    }
}
