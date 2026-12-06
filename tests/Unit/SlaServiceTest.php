<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\SlaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SlaServiceTest extends TestCase
{
    use RefreshDatabase;

    private SlaService $sla;

    private Department $department;

    private TicketCategory $category;

    private User $customer;

    private User $agent;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sla = new SlaService();
        $this->department = Department::create(['name' => 'الدعم الفني']);
        $this->category = TicketCategory::create(['name' => 'مشكلة تقنية', 'department_id' => $this->department->id]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->agent = User::factory()->create(['role' => 'agent', 'department_id' => $this->department->id]);
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function makeTicket(array $overrides = []): Ticket
    {
        static $seq = 0;
        $seq++;

        $ticket = Ticket::create(array_merge([
            'number' => 'TKT-2026-'.str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            'customer_id' => $this->customer->id,
            'agent_id' => $this->agent->id,
            'department_id' => $this->department->id,
            'category_id' => $this->category->id,
            'subject' => 'تذكرة اختبار',
            'priority' => 'normal',
            'status' => 'open',
            'source' => 'portal',
        ], $overrides));

        // تثبيت وقت الإنشاء عند الحاجة (خارج fillable).
        if (isset($overrides['created_at'])) {
            $ticket->forceFill(['created_at' => $overrides['created_at']])->save();
        }

        return $ticket->fresh();
    }

    public function test_due_dates_use_policy_minutes_for_each_priority(): void
    {
        $this->seed(\Database\Seeders\SlaPolicySeeder::class);
        $created = now()->subHour()->startOfSecond();
        $expected = [
            'low' => [480, 4320],
            'normal' => [240, 1440],
            'high' => [60, 480],
            'urgent' => [30, 240],
        ];

        foreach ($expected as $priority => [$first, $resolution]) {
            $ticket = $this->makeTicket(['priority' => $priority, 'created_at' => $created]);
            $due = $this->sla->dueDates($ticket);

            $this->assertEquals($created->copy()->addMinutes($first), $due['first_response_due_at']);
            $this->assertEquals($created->copy()->addMinutes($resolution), $due['resolution_due_at']);
        }
    }

    public function test_due_dates_fall_back_to_settings_when_no_policy_row(): void
    {
        Setting::set('sla_first_response_high', '90');
        Setting::set('sla_resolution_high', '900');

        $ticket = $this->makeTicket(['priority' => 'high', 'created_at' => now()]);
        $due = $this->sla->dueDates($ticket);
        $created = $ticket->fresh()->created_at; // بلا أجزاء الثانية (قاعدة البيانات تخزّن بالثواني)

        $this->assertEquals($created->copy()->addMinutes(90), $due['first_response_due_at']);
        $this->assertEquals($created->copy()->addMinutes(900), $due['resolution_due_at']);
    }

    public function test_due_dates_fall_back_to_defaults_when_no_policy_and_no_setting(): void
    {
        $ticket = $this->makeTicket(['priority' => 'urgent', 'created_at' => now()]);
        $due = $this->sla->dueDates($ticket);
        $created = $ticket->fresh()->created_at; // بلا أجزاء الثانية

        $this->assertEquals($created->copy()->addMinutes(30), $due['first_response_due_at']);
        $this->assertEquals($created->copy()->addMinutes(240), $due['resolution_due_at']);
    }

    public function test_check_breaches_flags_overdue_unresolved_ticket(): void
    {
        $ticket = $this->makeTicket([
            'priority' => 'urgent',
            'created_at' => now()->subHours(5),
            'first_response_due_at' => now()->subHours(2),
            'resolution_due_at' => now()->subHour(),
        ]);

        $flagged = $this->sla->checkBreaches();

        $this->assertSame(1, $flagged);
        $ticket->refresh();
        $this->assertTrue($ticket->sla_first_response_breached);
        $this->assertTrue($ticket->sla_resolution_breached);
        // التصعيد: رُفعت الأولوية مستوى واحد (urgent تبقى urgent) + ملاحظة داخلية.
        $this->assertSame('urgent', $ticket->priority);
        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id' => $ticket->id,
            'is_internal' => true,
        ]);
        // تنبيه واحد للوكيل وواحد للمدير.
        $this->assertDatabaseHas('notifications', ['user_id' => $this->agent->id, 'type' => 'sla_breach']);
        $this->assertDatabaseHas('notifications', ['user_id' => $this->admin->id, 'type' => 'sla_breach']);
    }

    public function test_check_breaches_bumps_priority_one_level_on_escalation(): void
    {
        $ticket = $this->makeTicket([
            'priority' => 'normal',
            'created_at' => now()->subDays(2),
            'first_response_due_at' => now()->subDay(),
            'resolution_due_at' => now()->addDay(),
        ]);

        $this->sla->checkBreaches();

        $ticket->refresh();
        $this->assertTrue($ticket->sla_first_response_breached);
        $this->assertFalse($ticket->sla_resolution_breached);
        $this->assertSame('high', $ticket->priority); // normal → high
    }

    public function test_ticket_with_response_before_due_is_not_flagged(): void
    {
        $ticket = $this->makeTicket([
            'priority' => 'normal',
            'created_at' => now()->subDays(2),
            'first_response_due_at' => now()->subDay(),
            'resolution_due_at' => now()->addDay(),
            'first_response_at' => now()->subHours(2),
        ]);

        $this->sla->checkBreaches();

        $ticket->refresh();
        $this->assertFalse($ticket->sla_first_response_breached);
        $this->assertFalse($ticket->sla_resolution_breached);
        $this->assertSame('normal', $ticket->priority);
    }

    public function test_check_breaches_never_flags_resolved_ticket(): void
    {
        $ticket = $this->makeTicket([
            'status' => 'resolved',
            'resolved_at' => now()->subHour(),
            'first_response_due_at' => now()->subDays(2),
            'resolution_due_at' => now()->subDays(2),
        ]);

        $flagged = $this->sla->checkBreaches();

        $this->assertSame(0, $flagged);
        $ticket->refresh();
        $this->assertFalse($ticket->sla_first_response_breached);
        $this->assertFalse($ticket->sla_resolution_breached);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_check_breaches_does_not_double_notify_already_breached_ticket(): void
    {
        $ticket = $this->makeTicket([
            'priority' => 'low',
            'created_at' => now()->subDays(9),
            'first_response_due_at' => now()->subDays(2),
            'resolution_due_at' => now()->subDay(),
        ]);

        $this->assertSame(1, $this->sla->checkBreaches());
        $this->assertSame(0, $this->sla->checkBreaches());

        $this->assertSame(1, Notification::where('user_id', $this->agent->id)->where('type', 'sla_breach')->count());
        $this->assertSame(1, Notification::where('user_id', $this->admin->id)->where('type', 'sla_breach')->count());
        // ملاحظة تصعيد واحدة فقط.
        $this->assertSame(1, TicketReply::where('ticket_id', $ticket->id)->where('is_internal', true)->count());
    }

    public function test_check_breaches_fills_missing_due_dates_before_checking(): void
    {
        $ticket = $this->makeTicket([
            'priority' => 'normal',
            'created_at' => now()->subDays(3),
            'first_response_due_at' => null,
            'resolution_due_at' => null,
        ]);

        $this->assertSame(1, $this->sla->checkBreaches());

        $ticket->refresh();
        $this->assertNotNull($ticket->first_response_due_at);
        $this->assertNotNull($ticket->resolution_due_at);
        $this->assertTrue($ticket->sla_first_response_breached);
        $this->assertTrue($ticket->sla_resolution_breached);
    }

    public function test_first_response_and_resolution_times(): void
    {
        $ticket = $this->makeTicket([
            'created_at' => now()->subHours(10),
            'first_response_at' => now()->subHours(9),
            'resolved_at' => now()->subHours(2),
        ]);

        $this->assertSame(60, $this->sla->firstResponseTime($ticket));
        $this->assertSame(480, $this->sla->resolutionTime($ticket));
    }

    public function test_first_response_and_resolution_times_null_when_not_happened(): void
    {
        $ticket = $this->makeTicket();

        $this->assertNull($this->sla->firstResponseTime($ticket));
        $this->assertNull($this->sla->resolutionTime($ticket));
    }

    public function test_policy_seeder_seeds_all_four_priorities(): void
    {
        $this->seed(\Database\Seeders\SlaPolicySeeder::class);

        $this->assertDatabaseCount('sla_policies', 4);
        $this->assertDatabaseHas('sla_policies', ['priority' => 'low', 'first_response_minutes' => 480, 'resolution_minutes' => 4320]);
        $this->assertDatabaseHas('sla_policies', ['priority' => 'normal', 'first_response_minutes' => 240, 'resolution_minutes' => 1440]);
        $this->assertDatabaseHas('sla_policies', ['priority' => 'high', 'first_response_minutes' => 60, 'resolution_minutes' => 480]);
        $this->assertDatabaseHas('sla_policies', ['priority' => 'urgent', 'first_response_minutes' => 30, 'resolution_minutes' => 240]);
    }
}
