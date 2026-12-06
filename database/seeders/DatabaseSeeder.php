<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // --- Worker 1: البيانات الأساسية ---
        $this->call([
            DepartmentSeeder::class,
            TicketCategorySeeder::class,
            SettingSeeder::class,
            UserSeeder::class,
        ]);

        // --- Worker 2: التذاكر والردود والماكرو (تُضاف هنا عند اكتمالها) ---
        // $this->call(TicketSeeder::class);
        // $this->call(MacroSeeder::class);

        // --- Worker 3: قاعدة المعرفة (تُضاف هنا عند اكتمالها) ---
        // $this->call(KbSeeder::class);

        // --- Worker 4: الإشعارات وسياسات SLA (تُضاف هنا عند اكتمالها) ---
        // $this->call(SlaPolicySeeder::class);
        // $this->call(NotificationSeeder::class);
    }
}
