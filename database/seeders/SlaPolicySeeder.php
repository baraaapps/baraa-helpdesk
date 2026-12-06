<?php

namespace Database\Seeders;

use App\Models\SlaPolicy;
use Illuminate\Database\Seeder;

class SlaPolicySeeder extends Seeder
{
    public function run(): void
    {
        // القيم مطابقة للمواصفات ولإعدادات settings (low 480/4320، normal 240/1440،
        // high 60/480، urgent 30/240 بالدقائق).
        $policies = [
            'low' => ['first_response_minutes' => 480, 'resolution_minutes' => 4320],
            'normal' => ['first_response_minutes' => 240, 'resolution_minutes' => 1440],
            'high' => ['first_response_minutes' => 60, 'resolution_minutes' => 480],
            'urgent' => ['first_response_minutes' => 30, 'resolution_minutes' => 240],
        ];

        foreach ($policies as $priority => $minutes) {
            SlaPolicy::updateOrCreate(['priority' => $priority], $minutes);
        }
    }
}
