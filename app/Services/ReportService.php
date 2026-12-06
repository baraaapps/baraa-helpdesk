<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** مجاميع التقارير والإحصاءات عن التذاكر. */
class ReportService
{
    public const STATUSES = ['open', 'in_progress', 'waiting', 'on_hold', 'resolved', 'closed'];

    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /** عدد التذاكر لكل حالة (كل الحالات الست موجودة دائماً ولو بصفر). */
    public function ticketsByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);

        $rows = Ticket::query()
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        foreach ($rows as $status => $total) {
            $counts[$status] = (int) $total;
        }

        return $counts;
    }

    /** عدد التذاكر لكل تصنيف (باسم التصنيف، والتصنيفات بلا تذاكر بصفر). */
    public function ticketsByCategory(): array
    {
        // Worker 5 fix: pluck('name','id') ثم map() كان يُبقي مفاتيح id الرقمية
        // فظهرت صفوف بأرقام التصنيفات وعدد 0 في جدول التقارير — نبني المصفوفة
        // بمفاتيح أسماء التصنيفات مباشرة.
        $counts = TicketCategory::query()
            ->orderBy('name')
            ->pluck('name')
            ->mapWithKeys(fn ($name) => [$name => 0])
            ->toArray();

        $rows = Ticket::query()
            ->select('category_id', DB::raw('count(*) as total'))
            ->whereNotNull('category_id')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');

        foreach ($rows as $categoryId => $total) {
            $name = TicketCategory::find($categoryId)?->name ?? 'بدون تصنيف';
            $counts[$name] = ($counts[$name] ?? 0) + (int) $total;
        }

        return $counts;
    }

    /** عدد التذاكر لكل أولوية (كل الأولويات الأربع موجودة دائماً ولو بصفر). */
    public function ticketsByPriority(): array
    {
        $counts = array_fill_keys(self::PRIORITIES, 0);

        $rows = Ticket::query()
            ->select('priority', DB::raw('count(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority');

        foreach ($rows as $priority => $total) {
            $counts[$priority] = (int) $total;
        }

        return $counts;
    }

    /** متوسط دقائق أول استجابة فعلية، أو null إن لم توجد استجابات. */
    public function avgFirstResponseMinutes(): ?float
    {
        $tickets = Ticket::query()->whereNotNull('first_response_at')->get();

        if ($tickets->isEmpty()) {
            return null;
        }

        $total = $tickets->sum(fn (Ticket $t) => $t->created_at->diffInMinutes($t->first_response_at));

        return round($total / $tickets->count(), 2);
    }

    /** متوسط دقائق الحل الفعلية، أو null إن لم توجد تذاكر محلولة. */
    public function avgResolutionMinutes(): ?float
    {
        $tickets = Ticket::query()->whereNotNull('resolved_at')->get();

        if ($tickets->isEmpty()) {
            return null;
        }

        $total = $tickets->sum(fn (Ticket $t) => $t->created_at->diffInMinutes($t->resolved_at));

        return round($total / $tickets->count(), 2);
    }

    /**
     * نسبة الالتزام بـ SLA: التذاكر المحلولة/المغلقة التي حُلّت ضمن موعد الحل
     * ÷ كل المحلولة/المغلقة (كنسبة مئوية 0–100؛ 100 إن لم توجد محلولة).
     * التذكرة بلا موعد حل تُحتسب ملتزمة.
     */
    public function slaCompliancePercent(): float
    {
        $resolved = Ticket::query()
            ->whereIn('status', ['resolved', 'closed'])
            ->whereNotNull('resolved_at')
            ->get();

        if ($resolved->isEmpty()) {
            return 100.0;
        }

        $within = $resolved->filter(
            fn (Ticket $t) => ! $t->resolution_due_at || $t->resolved_at->lte($t->resolution_due_at)
        )->count();

        return round($within / $resolved->count() * 100, 2);
    }

    /** متوسط تقييم CSAT (عبر CsatService). */
    public function csatAverage(): ?float
    {
        return app(CsatService::class)->average();
    }

    /**
     * التذاكر لكل وكيل: صف لكل مستخدم بدور agent/admin
     * (الاسم، الإجمالي، المفتوحة، المحلولة)، مرتبة تنازلياً بالإجمالي،
     * إضافة صف «غير مُسندة» للتذاكر بلا وكيل.
     *
     * @return array<int, array{agent_id: int|null, name: string, total: int, open: int, resolved: int}>
     */
    public function ticketsPerAgent(): array
    {
        $rows = [];

        $agents = User::query()->whereIn('role', ['agent', 'admin'])->orderBy('name')->get();

        foreach ($agents as $agent) {
            $tickets = Ticket::query()->where('agent_id', $agent->id);
            $rows[] = [
                'agent_id' => $agent->id,
                'name' => $agent->name,
                'total' => (clone $tickets)->count(),
                'open' => (clone $tickets)->whereNotIn('status', ['resolved', 'closed'])->count(),
                'resolved' => (clone $tickets)->whereIn('status', ['resolved', 'closed'])->count(),
            ];
        }

        $unassigned = Ticket::query()->whereNull('agent_id');
        $rows[] = [
            'agent_id' => null,
            'name' => 'غير مُسندة',
            'total' => (clone $unassigned)->count(),
            'open' => (clone $unassigned)->whereNotIn('status', ['resolved', 'closed'])->count(),
            'resolved' => (clone $unassigned)->whereIn('status', ['resolved', 'closed'])->count(),
        ];

        usort($rows, fn ($a, $b) => $b['total'] <=> $a['total']);

        return $rows;
    }

    /** عدد التذاكر المنشأة في كل يوم من آخر 14 يوماً (شاملة اليوم، والأيام بلا تذاكر بصفر). */
    public function trendLast14Days(): array
    {
        $trend = [];

        for ($i = 13; $i >= 0; $i--) {
            $trend[now()->subDays($i)->toDateString()] = 0;
        }

        $rows = Ticket::query()
            ->select(DB::raw('date(created_at) as day'), DB::raw('count(*) as total'))
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->groupBy('day')
            ->pluck('total', 'day');

        foreach ($rows as $day => $total) {
            $trend[$day] = (int) $total;
        }

        return $trend;
    }
}
