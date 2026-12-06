<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\CsatService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CsatAndReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private Department $department;

    private TicketCategory $category;

    private TicketCategory $billingCategory;

    private User $customer;

    private User $agent;

    private User $agent2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->department = Department::create(['name' => 'الدعم الفني']);
        $this->category = TicketCategory::create(['name' => 'مشكلة تقنية', 'department_id' => $this->department->id]);
        $this->billingCategory = TicketCategory::create(['name' => 'استفسار عن الفاتورة', 'department_id' => $this->department->id]);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $this->agent = User::factory()->create(['role' => 'agent', 'department_id' => $this->department->id]);
        $this->agent2 = User::factory()->create(['role' => 'agent', 'department_id' => $this->department->id]);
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

        foreach (['created_at', 'first_response_at', 'resolved_at'] as $field) {
            if (isset($overrides[$field])) {
                $ticket->forceFill([$field => $overrides[$field]]);
            }
        }
        $ticket->save();

        return $ticket->fresh();
    }

    // --- CsatService ---

    public function test_csat_average_and_distribution(): void
    {
        $this->makeTicket(['status' => 'resolved', 'resolved_at' => now(), 'csat_rating' => 5]);
        $this->makeTicket(['status' => 'closed', 'resolved_at' => now(), 'csat_rating' => 4]);
        $this->makeTicket(['status' => 'resolved', 'resolved_at' => now(), 'csat_rating' => 4]);
        $this->makeTicket(['status' => 'open']); // بلا تقييم — لا تدخل في المتوسط

        $csat = new CsatService();

        $this->assertSame(4.33, $csat->average());
        $this->assertSame([1 => 0, 2 => 0, 3 => 0, 4 => 2, 5 => 1], $csat->distribution());
    }

    public function test_csat_average_null_when_no_ratings(): void
    {
        $csat = new CsatService();

        $this->assertNull($csat->average());
        $this->assertSame([1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0], $csat->distribution());
        $this->assertSame(0.0, $csat->responseRate());
    }

    public function test_csat_response_rate(): void
    {
        $this->makeTicket(['status' => 'resolved', 'resolved_at' => now(), 'csat_rating' => 5]);
        $this->makeTicket(['status' => 'resolved', 'resolved_at' => now(), 'csat_rating' => 3]);
        $this->makeTicket(['status' => 'closed', 'resolved_at' => now()]); // محلولة بلا تقييم
        $this->makeTicket(['status' => 'open']); // مفتوحة — خارج المقام

        $this->assertSame(66.67, (new CsatService())->responseRate());
    }

    // --- ReportService ---

    public function test_tickets_by_status_priority_and_category(): void
    {
        $this->makeTicket(['status' => 'open', 'priority' => 'low']);
        $this->makeTicket(['status' => 'in_progress', 'priority' => 'high', 'category_id' => $this->billingCategory->id]);
        $this->makeTicket(['status' => 'resolved', 'priority' => 'urgent', 'resolved_at' => now()]);

        $reports = new ReportService();

        $byStatus = $reports->ticketsByStatus();
        $this->assertSame(1, $byStatus['open']);
        $this->assertSame(1, $byStatus['in_progress']);
        $this->assertSame(1, $byStatus['resolved']);
        $this->assertSame(0, $byStatus['closed']); // الحالات الصفرية موجودة

        $byPriority = $reports->ticketsByPriority();
        $this->assertSame(1, $byPriority['low']);
        $this->assertSame(1, $byPriority['high']);
        $this->assertSame(1, $byPriority['urgent']);
        $this->assertSame(0, $byPriority['normal']);

        $byCategory = $reports->ticketsByCategory();
        $this->assertSame(2, $byCategory['مشكلة تقنية']);
        $this->assertSame(1, $byCategory['استفسار عن الفاتورة']);
    }

    public function test_avg_first_response_and_resolution_minutes(): void
    {
        $this->makeTicket([
            'created_at' => now()->subHours(10),
            'first_response_at' => now()->subHours(9),
            'resolved_at' => now()->subHours(2),
            'status' => 'resolved',
        ]);
        $this->makeTicket([
            'created_at' => now()->subHours(5),
            'first_response_at' => now()->subHours(4),
            'resolved_at' => now()->subHours(1),
            'status' => 'resolved',
        ]);
        $this->makeTicket(['status' => 'open']); // بلا أوقات — لا تدخل في المتوسط

        $reports = new ReportService();

        $this->assertSame(60.0, $reports->avgFirstResponseMinutes());
        $this->assertSame(360.0, $reports->avgResolutionMinutes());
    }

    public function test_avg_times_null_when_no_data(): void
    {
        $reports = new ReportService();

        $this->assertNull($reports->avgFirstResponseMinutes());
        $this->assertNull($reports->avgResolutionMinutes());
        $this->assertSame(100.0, $reports->slaCompliancePercent()); // بلا محلولة = 100%
    }

    public function test_sla_compliance_percent(): void
    {
        // حُلّت ضمن الموعد.
        $this->makeTicket([
            'status' => 'resolved',
            'resolved_at' => now()->subHour(),
            'resolution_due_at' => now()->addHour(),
        ]);
        // حُلّت بعد الموعد.
        $this->makeTicket([
            'status' => 'resolved',
            'resolved_at' => now()->subHour(),
            'resolution_due_at' => now()->subHours(2),
        ]);
        // مفتوحة — خارج الحساب.
        $this->makeTicket(['status' => 'open']);

        $this->assertSame(50.0, (new ReportService())->slaCompliancePercent());
    }

    public function test_tickets_per_agent(): void
    {
        $this->makeTicket(['agent_id' => $this->agent->id, 'status' => 'open']);
        $this->makeTicket(['agent_id' => $this->agent->id, 'status' => 'resolved', 'resolved_at' => now()]);
        $this->makeTicket(['agent_id' => $this->agent2->id, 'status' => 'open']);
        $this->makeTicket(['agent_id' => null, 'status' => 'open']);

        $perAgent = (new ReportService())->ticketsPerAgent();
        $byName = collect($perAgent)->keyBy('name');

        $this->assertSame(2, $byName[$this->agent->name]['total']);
        $this->assertSame(1, $byName[$this->agent->name]['open']);
        $this->assertSame(1, $byName[$this->agent->name]['resolved']);
        $this->assertSame(1, $byName[$this->agent2->name]['total']);
        $this->assertSame(1, $byName['غير مُسندة']['total']);
    }

    public function test_trend_last_14_days(): void
    {
        $this->makeTicket(['created_at' => now()]);
        $this->makeTicket(['created_at' => now()]);
        $this->makeTicket(['created_at' => now()->subDay()]);
        $this->makeTicket(['created_at' => now()->subDays(13)]);

        $trend = (new ReportService())->trendLast14Days();

        $this->assertCount(14, $trend);
        $this->assertSame(2, $trend[now()->toDateString()]);
        $this->assertSame(1, $trend[now()->subDay()->toDateString()]);
        $this->assertSame(1, $trend[now()->subDays(13)->toDateString()]);
        $this->assertSame(0, $trend[now()->subDays(5)->toDateString()]);
    }
}
