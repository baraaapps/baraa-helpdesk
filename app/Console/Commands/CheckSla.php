<?php

namespace App\Console\Commands;

use App\Services\SlaService;
use Illuminate\Console\Command;

class CheckSla extends Command
{
    protected $signature = 'sla:check';

    protected $description = 'فحص تجاوزات SLA للتذاكر المفتوحة: تمييز التجاوزات، إرسال التنبيهات، وتصعيد الأولوية';

    public function handle(SlaService $sla): int
    {
        $flagged = $sla->checkBreaches();

        if ($flagged === 0) {
            $this->info('لا توجد تجاوزات SLA جديدة.');
        } else {
            $this->info("تم تمييز {$flagged} تذكرة بتجاوز SLA جديد وإرسال التنبيهات وتصعيدها.");
        }

        return self::SUCCESS;
    }
}
