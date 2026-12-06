<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\TicketReply;
use App\Models\User;
use InvalidArgumentException;

class TicketService
{
    /** إنشاء تذكرة جديدة: ترقيم + قسم تلقائي من التصنيف + مواعيد SLA. */
    public function createTicket(array $data, User $customer): Ticket
    {
        $priority = $data['priority'] ?? 'normal';

        if (! in_array($priority, Ticket::PRIORITIES, true)) {
            throw new InvalidArgumentException("الأولوية غير صالحة: {$priority}");
        }

        $category = TicketCategory::findOrFail($data['category_id']);

        $ticket = Ticket::create([
            'number' => $this->nextNumber(),
            'customer_id' => $customer->id,
            'agent_id' => $data['agent_id'] ?? null,
            'department_id' => $data['department_id'] ?? $category->department_id,
            'category_id' => $category->id,
            'subject' => $data['subject'],
            'priority' => $priority,
            'status' => 'open',
            'source' => $data['source'] ?? 'portal',
        ]);

        $this->applySlaDueDates($ticket);

        return $ticket->fresh();
    }

    /** الرقم التسلسلي التالي بصيغة TKT-{YYYY}-{seq بأربعة أرقام}. */
    public function nextNumber(): string
    {
        $year = now()->year;
        $count = Ticket::where('number', 'like', "TKT-{$year}-%")->count();

        return sprintf('TKT-%d-%04d', $year, $count + 1);
    }

    /** تغيير الحالة مع فرض خريطة الانتقالات وتسجيل أوقات الحل/الإغلاق. */
    public function changeStatus(Ticket $ticket, string $status, User $actor): Ticket
    {
        if (! in_array($status, Ticket::STATUSES, true)) {
            throw new InvalidArgumentException("الحالة غير صالحة: {$status}");
        }

        if ($status === $ticket->status) {
            return $ticket;
        }

        $allowed = Ticket::TRANSITIONS[$ticket->status] ?? [];

        if (! in_array($status, $allowed, true)) {
            throw new InvalidArgumentException(
                "لا يمكن نقل التذكرة من «{$ticket->statusLabel()}» إلى «".(Ticket::STATUS_LABELS[$status] ?? $status).'»'
            );
        }

        $updates = ['status' => $status];

        if ($status === 'resolved') {
            $updates['resolved_at'] = now();
        }

        if ($status === 'closed') {
            $updates['closed_at'] = now();
            $updates['resolved_at'] = $ticket->resolved_at ?? now();
        }

        if ($status === 'open') {
            // إعادة الفتح: مسح أوقات الحل والإغلاق.
            $updates['resolved_at'] = null;
            $updates['closed_at'] = null;
        }

        $ticket->update($updates);

        return $ticket->fresh();
    }

    /** إضافة رد (عام أو ملاحظة داخلية) مع تحديث الحالة وأول استجابة. */
    public function addReply(Ticket $ticket, User $user, string $body, bool $isInternal = false): TicketReply
    {
        $isStaff = $user->isAgent() || $user->isAdmin();
        $isFirstResponse = false;

        if ($isStaff && ! $isInternal && $ticket->first_response_at === null) {
            $isFirstResponse = true;
            $ticket->update(['first_response_at' => now()]);
        }

        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $user->id,
            'body' => $body,
            'is_internal' => $isInternal,
            'is_first_response' => $isFirstResponse,
        ]);

        // رد الوكيل ينقل التذكرة من مفتوحة إلى قيد المعالجة.
        if ($isStaff && ! $isInternal && $ticket->status === 'open') {
            $ticket->update(['status' => 'in_progress']);
        }

        // رد العميل ينقل التذكرة من بانتظار العميل إلى مفتوحة.
        if (! $isStaff && $ticket->status === 'waiting') {
            $ticket->update(['status' => 'open']);
        }

        return $reply;
    }

    /**
     * حساب مواعيد SLA. يستخدم SlaService عند توفره (Worker 4)،
     * وإلا يحسب من إعدادات Setting بالدقائق من الآن.
     */
    protected function applySlaDueDates(Ticket $ticket): void
    {
        if (class_exists(SlaService::class)) {
            $due = (new SlaService)->dueDates($ticket);
            $ticket->update([
                'first_response_due_at' => $due['first_response_due_at'] ?? $due[0] ?? null,
                'resolution_due_at' => $due['resolution_due_at'] ?? $due[1] ?? null,
            ]);

            return;
        }

        $ticket->update([
            'first_response_due_at' => now()->addMinutes(
                (int) Setting::get('sla_first_response_'.$ticket->priority, 240)
            ),
            'resolution_due_at' => now()->addMinutes(
                (int) Setting::get('sla_resolution_'.$ticket->priority, 1440)
            ),
        ]);
    }
}
