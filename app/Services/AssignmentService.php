<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use InvalidArgumentException;

class AssignmentService
{
    /** إسناد تذكرة إلى وكيل (يجب أن ينتمي لقسم التذكرة ما لم يكن مديراً). */
    public function assign(Ticket $ticket, User $agent): Ticket
    {
        if (! $agent->isAgent() && ! $agent->isAdmin()) {
            throw new InvalidArgumentException('يمكن الإسناد إلى وكيل أو مدير فقط.');
        }

        if ($agent->isAgent() && $agent->department_id !== $ticket->department_id) {
            throw new InvalidArgumentException('الوكيل لا ينتمي إلى قسم هذه التذكرة.');
        }

        $ticket->update(['agent_id' => $agent->id]);

        return $ticket->fresh();
    }

    /** إسناد تلقائي لأقل وكيل مشغول في قسم التذكرة (بعدد التذاكر المفتوحة). */
    public function autoAssign(Ticket $ticket): ?Ticket
    {
        $agents = User::where('role', 'agent')
            ->where('department_id', $ticket->department_id)
            ->withCount(['assignedTickets as open_tickets_count' => function ($q) {
                $q->whereIn('status', Ticket::OPEN_STATUSES);
            }])
            ->orderBy('open_tickets_count')
            ->orderBy('id')
            ->get();

        if ($agents->isEmpty()) {
            return null;
        }

        return $this->assign($ticket, $agents->first());
    }

    /** عدد تذاكر الوكيل حسب الحالة + الإجمالي. */
    public function workload(User $agent): array
    {
        $counts = Ticket::where('agent_id', $agent->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $workload = ['total' => 0];

        foreach (Ticket::STATUSES as $status) {
            $workload[$status] = (int) ($counts[$status] ?? 0);
            $workload['total'] += $workload[$status];
        }

        return $workload;
    }
}
