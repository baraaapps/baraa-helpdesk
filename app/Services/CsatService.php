<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/** مجاميع رضا العملاء (CSAT) عن التذاكر المقيَّمة. */
class CsatService
{
    /** متوسط التقييم (1–5) أو null إن لم توجد تقييمات. */
    public function average(): ?float
    {
        $avg = Ticket::query()->whereNotNull('csat_rating')->avg('csat_rating');

        return $avg === null ? null : round((float) $avg, 2);
    }

    /** توزيع التقييمات: عدد التذاكر لكل تقييم من 1 إلى 5. */
    public function distribution(): array
    {
        $counts = array_fill(1, 5, 0);

        $rows = Ticket::query()
            ->select('csat_rating', DB::raw('count(*) as total'))
            ->whereNotNull('csat_rating')
            ->groupBy('csat_rating')
            ->pluck('total', 'csat_rating');

        foreach ($rows as $rating => $total) {
            $counts[(int) $rating] = (int) $total;
        }

        return $counts;
    }

    /**
     * نسبة الاستجابة: التذاكر المحلولة/المغلقة المقيَّمة ÷ كل المحلولة/المغلقة،
     * كنسبة مئوية 0–100 (0 إن لم توجد تذاكر محلولة/مغلقة).
     */
    public function responseRate(): float
    {
        $resolved = Ticket::query()->whereIn('status', ['resolved', 'closed'])->count();

        if ($resolved === 0) {
            return 0.0;
        }

        $rated = Ticket::query()
            ->whereIn('status', ['resolved', 'closed'])
            ->whereNotNull('csat_rating')
            ->count();

        return round($rated / $resolved * 100, 2);
    }
}
