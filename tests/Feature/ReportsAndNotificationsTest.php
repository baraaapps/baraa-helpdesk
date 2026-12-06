<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $agent;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->agent = User::factory()->create(['role' => 'agent']);
        $this->customer = User::factory()->create(['role' => 'customer']);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        static $seq = 0;
        $seq++;

        $department = Department::firstOrCreate(['name' => 'الدعم الفني']);
        $category = TicketCategory::firstOrCreate(['name' => 'مشكلة تقنية', 'department_id' => $department->id]);

        return Ticket::create(array_merge([
            'number' => 'TKT-2026-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'customer_id' => $this->customer->id,
            'agent_id' => $this->agent->id,
            'department_id' => $department->id,
            'category_id' => $category->id,
            'subject' => 'تذكرة اختبار',
            'priority' => 'normal',
            'status' => 'open',
            'source' => 'portal',
        ], $overrides));
    }

    public function test_guest_is_redirected_to_login_from_reports(): void
    {
        $this->get('/agent/reports')->assertRedirect('/login');
        $this->get('/agent/notifications')->assertRedirect('/login');
    }

    public function test_customer_cannot_open_reports_or_notifications(): void
    {
        $this->actingAs($this->customer)->get('/agent/reports')->assertForbidden();
        $this->actingAs($this->customer)->get('/agent/notifications')->assertForbidden();
    }

    public function test_admin_and_agent_can_open_reports_with_kpis(): void
    {
        $this->makeTicket(['status' => 'resolved', 'resolved_at' => now(), 'csat_rating' => 5]);

        $this->actingAs($this->admin)->get('/agent/reports')
            ->assertOk()
            ->assertSee('التقارير')
            ->assertSee('إجمالي التذاكر')
            ->assertSee('الالتزام باتفاقية SLA');

        $this->actingAs($this->agent)->get('/agent/reports')->assertOk();
    }

    public function test_notifications_list_shows_unread_first(): void
    {
        Notification::notify($this->agent->id, 'ticket_created', 'تذكرة جديدة', 'تفاصيل');
        $read = Notification::notify($this->agent->id, 'ticket_created', 'تذكرة قديمة', 'تفاصيل');
        $read->markAsRead();

        $response = $this->actingAs($this->agent)->get('/agent/notifications');

        $response->assertOk()->assertSee('تذكرة جديدة')->assertSee('تذكرة قديمة');
        $this->assertTrue(strpos($response->getContent(), 'تذكرة جديدة') < strpos($response->getContent(), 'تذكرة قديمة'));
    }

    public function test_mark_single_notification_as_read(): void
    {
        $notification = Notification::notify($this->agent->id, 'ticket_created', 'تذكرة جديدة', 'تفاصيل');

        $this->actingAs($this->agent)
            ->post("/agent/notifications/{$notification->id}/read")
            ->assertRedirect();

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_cannot_mark_other_users_notification_as_read(): void
    {
        $notification = Notification::notify($this->admin->id, 'ticket_created', 'تنبيه المدير', 'تفاصيل');

        $this->actingAs($this->agent)
            ->post("/agent/notifications/{$notification->id}/read")
            ->assertNotFound();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_read_all_marks_only_current_user_notifications(): void
    {
        Notification::notify($this->agent->id, 'ticket_created', 'أول', 'تفاصيل');
        Notification::notify($this->agent->id, 'ticket_created', 'ثانٍ', 'تفاصيل');
        $adminNote = Notification::notify($this->admin->id, 'ticket_created', 'للمدير', 'تفاصيل');

        $this->actingAs($this->agent)
            ->post('/agent/notifications/read-all')
            ->assertRedirect();

        $this->assertSame(0, Notification::forUser($this->agent->id)->unread()->count());
        $this->assertFalse($adminNote->fresh()->is_read);
    }

    public function test_unread_badge_count_is_shared_with_views(): void
    {
        Notification::notify($this->admin->id, 'ticket_created', 'أول', 'تفاصيل');
        Notification::notify($this->admin->id, 'ticket_created', 'ثانٍ', 'تفاصيل');

        $this->actingAs($this->admin)->get('/agent/reports')
            ->assertOk()
            ->assertSee('nav-badge'); // شارة العدّاد في الشريط الجانبي
    }
}
