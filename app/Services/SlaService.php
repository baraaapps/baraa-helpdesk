<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Setting;
use App\Models\SlaPolicy;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * خدمة اتفاقية مستوى الخدمة (SLA).
 *
 * ملاحظة: حساب المواعيد النهائية دقائق تقويمية عادية من وقت إنشاء التذكرة
 * (created_at + عدد الدقائق). ساعات العمل وأيام العمل (working_hours_start/end
 * و working_days في الإعدادات) غير مستخدمة هنا — النظام غير واعٍ بساعات العمل
 * حسب المواصفات، وهذا موثّق كقيد معروف.
 */
class SlaService
{
    /** ترتيب الأولويات من الأقل إلى الأعلى إلحاحاً. */
    public const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /**
     * دقائق أول استجابة لأولوية معينة: من جدول sla_policies،
     * وعند غيابه من إعدادات settings، وعند غيابها من القيم الافتراضية.
     */
    public function firstResponseMinutes(string $priority): int
    {
        $policy = SlaPolicy::forPriority($priority);

        if ($policy) {
            return (int) $policy->first_response_minutes;
        }

        return (int) Setting::get(
            "sla_first_response_{$priority}",
            SlaPolicy::DEFAULTS[$priority]['first_response'] ?? 240
        );
    }

    /** دقائق الحل لأولوية معينة (نفس سلسلة الرجوع أعلاه). */
    public function resolutionMinutes(string $priority): int
    {
        $policy = SlaPolicy::forPriority($priority);

        if ($policy) {
            return (int) $policy->resolution_minutes;
        }

        return (int) Setting::get(
            "sla_resolution_{$priority}",
            SlaPolicy::DEFAULTS[$priority]['resolution'] ?? 1440
        );
    }

    /**
     * المواعيد النهائية لتذكرة: أول استجابة + الحل،
     * محسوبة من created_at (أو الآن إن غاب).
     *
     * @return array{first_response_due_at: \Carbon\CarbonInterface, resolution_due_at: \Carbon\CarbonInterface}
     */
    public function dueDates(Ticket $ticket): array
    {
        $base = $ticket->created_at ? $ticket->created_at->copy() : now();

        return [
            'first_response_due_at' => $base->copy()->addMinutes($this->firstResponseMinutes($ticket->priority)),
            'resolution_due_at' => $base->copy()->addMinutes($this->resolutionMinutes($ticket->priority)),
        ];
    }

    /** دقائق أول استجابة فعلية، أو null إن لم تحدث بعد. */
    public function firstResponseTime(Ticket $ticket): ?int
    {
        if (! $ticket->first_response_at || ! $ticket->created_at) {
            return null;
        }

        return (int) $ticket->created_at->diffInMinutes($ticket->first_response_at);
    }

    /** دقائق الحل الفعلية، أو null إن لم تُحل بعد. */
    public function resolutionTime(Ticket $ticket): ?int
    {
        if (! $ticket->resolved_at || ! $ticket->created_at) {
            return null;
        }

        return (int) $ticket->created_at->diffInMinutes($ticket->resolved_at);
    }

    /** الأولوية الأعلى بمستوى واحد (urgent تبقى urgent). */
    public static function nextPriority(string $priority): string
    {
        $index = array_search($priority, self::PRIORITIES, true);

        if ($index === false) {
            return 'normal';
        }

        return self::PRIORITIES[min($index + 1, count(self::PRIORITIES) - 1)];
    }

    /**
     * فحص كل التذاكر المفتوحة وتمييز تجاوزات SLA.
     *
     * - تجاوز أول استجابة: مرّ first_response_due_at ولم تُسجَّل first_response_at
     *   والتذكرة ليست محلولة/مغلقة.
     * - تجاوز الحل: مرّ resolution_due_at والتذكرة ليست محلولة/مغلقة.
     * - التذاكر المحلولة/المغلقة لا تُعلَّم أبداً بتجاوز جديد.
     * - التنبيه يُرسل مرة واحدة فقط: عند الانتقال من false إلى true فقط.
     * - التصعيد (عند أي تجاوز جديد): رفع الأولوية مستوى واحد + ملاحظة داخلية
     *   في الردود (TicketReply is_internal=true) — إن كان نموذج TicketReply
     *   موجوداً، وإلا يُتخطى تسجيل الملاحظة.
     *
     * @return int عدد التذاكر التي عُلّمت بتجاوز جديد في هذا التشغيل.
     */
    public function checkBreaches(): int
    {
        $now = now();
        $flagged = 0;

        $tickets = Ticket::query()
            ->whereNotIn('status', ['resolved', 'closed'])
            ->get();

        foreach ($tickets as $ticket) {
            DB::transaction(function () use ($ticket, $now, &$flagged) {
                // تعبئة المواعيد النهائية إن كانت فارغة (تذاكر قديمة قبل إدخال SLA).
                if (! $ticket->first_response_due_at || ! $ticket->resolution_due_at) {
                    $ticket->fill($this->dueDates($ticket))->save();
                }

                $newFirstResponseBreach = ! $ticket->sla_first_response_breached
                    && ! $ticket->first_response_at
                    && $ticket->first_response_due_at
                    && $ticket->first_response_due_at->lt($now);

                $newResolutionBreach = ! $ticket->sla_resolution_breached
                    && $ticket->resolution_due_at
                    && $ticket->resolution_due_at->lt($now);

                if (! $newFirstResponseBreach && ! $newResolutionBreach) {
                    return;
                }

                $ticket->sla_first_response_breached = $ticket->sla_first_response_breached || $newFirstResponseBreach;
                $ticket->sla_resolution_breached = $ticket->sla_resolution_breached || $newResolutionBreach;

                // التصعيد مرة واحدة لكل تشغيل يظهر فيه تجاوز جديد.
                $oldPriority = $ticket->priority;
                $ticket->priority = self::nextPriority($ticket->priority);
                $ticket->save();

                $breachKinds = [];
                if ($newFirstResponseBreach) {
                    $breachKinds[] = 'أول استجابة';
                }
                if ($newResolutionBreach) {
                    $breachKinds[] = 'الحل';
                }

                $this->notifyBreach($ticket, $breachKinds);

                if (class_exists(TicketReply::class)) {
                    // user_id غير nullable في ticket_replies — نستخدم الوكيل المُسند
                    // أو أول مدير عند غيابه.
                    $noteUserId = $ticket->agent_id
                        ?? User::query()->where('role', 'admin')->value('id');

                    if ($noteUserId) {
                        TicketReply::create([
                            'ticket_id' => $ticket->id,
                            'user_id' => $noteUserId,
                            'body' => 'تصعيد تلقائي بسبب تجاوز SLA ('.implode(' و', $breachKinds).') — رُفعت الأولوية من '.$this->priorityLabel($oldPriority).' إلى '.$this->priorityLabel($ticket->priority).'.',
                            'is_internal' => true,
                            'is_first_response' => false,
                        ]);
                    }
                }

                $flagged++;
            });
        }

        return $flagged;
    }

    /** إرسال تنبيه التجاوز للوكيل المُسند ولجميع المدراء (مرة واحدة لكل تجاوز جديد). */
    protected function notifyBreach(Ticket $ticket, array $breachKinds): void
    {
        $title = 'تجاوز SLA في التذكرة '.$ticket->number;
        $body = 'تجاوزت التذكرة «'.$ticket->subject.'» موعد '.implode(' وموعد ', $breachKinds).'.';

        $recipients = User::query()
            ->where('role', 'admin')
            ->pluck('id')
            ->all();

        if ($ticket->agent_id) {
            $recipients[] = (int) $ticket->agent_id;
        }

        foreach (array_unique($recipients) as $userId) {
            Notification::notify($userId, 'sla_breach', $title, $body, '/agent/tickets/'.$ticket->id);
        }
    }

    protected function priorityLabel(string $priority): string
    {
        return [
            'low' => 'منخفضة',
            'normal' => 'عادية',
            'high' => 'عالية',
            'urgent' => 'عاجلة',
        ][$priority] ?? $priority;
    }
}
