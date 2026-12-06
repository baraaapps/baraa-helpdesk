<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Services\CsatService;
use App\Services\ReportService;
use App\Models\Ticket;

class ReportController extends Controller
{
    public function index(ReportService $reports, CsatService $csat)
    {
        $total = Ticket::query()->count();
        $open = Ticket::query()->whereNotIn('status', ['resolved', 'closed'])->count();
        $resolved = Ticket::query()->whereIn('status', ['resolved', 'closed'])->count();

        return view('agent.reports.index', [
            'total' => $total,
            'open' => $open,
            'resolved' => $resolved,
            'avgFirstResponse' => $reports->avgFirstResponseMinutes(),
            'avgResolution' => $reports->avgResolutionMinutes(),
            'slaCompliance' => $reports->slaCompliancePercent(),
            'csatAverage' => $csat->average(),
            'csatDistribution' => $csat->distribution(),
            'csatResponseRate' => $csat->responseRate(),
            'byStatus' => $reports->ticketsByStatus(),
            'byCategory' => $reports->ticketsByCategory(),
            'byPriority' => $reports->ticketsByPriority(),
            'perAgent' => $reports->ticketsPerAgent(),
            'trend' => $reports->trendLast14Days(),
        ]);
    }
}
