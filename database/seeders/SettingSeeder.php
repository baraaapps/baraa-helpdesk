<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'company_name' => 'شركة براعة للتقنية',
            'support_email' => 'support@baraaapps.com',
            // أول استجابة (بالدقائق)
            'sla_first_response_low' => '480',
            'sla_first_response_normal' => '240',
            'sla_first_response_high' => '60',
            'sla_first_response_urgent' => '30',
            // الحل (بالدقائق)
            'sla_resolution_low' => '4320',
            'sla_resolution_normal' => '1440',
            'sla_resolution_high' => '480',
            'sla_resolution_urgent' => '240',
            // ساعات العمل
            'working_hours_start' => '09:00',
            'working_hours_end' => '18:00',
            'working_days' => 'Sun-Thu',
            // رضا العملاء
            'csat_enabled' => '1',
        ];

        foreach ($settings as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
