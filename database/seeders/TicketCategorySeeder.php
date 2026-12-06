<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\TicketCategory;
use Illuminate\Database\Seeder;

class TicketCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'مشكلة تقنية', 'department' => 'الدعم الفني'],
            ['name' => 'استفسار عن الفاتورة', 'department' => 'الفوترة والاشتراكات'],
            ['name' => 'طلب استرداد', 'department' => 'الفوترة والاشتراكات'],
            ['name' => 'مشكلة في الحساب', 'department' => 'الحسابات'],
            ['name' => 'طلب ميزة جديدة', 'department' => 'المبيعات'],
            ['name' => 'أخرى', 'department' => 'الدعم الفني'],
        ];

        foreach ($categories as $category) {
            $department = Department::where('name', $category['department'])->firstOrFail();

            TicketCategory::updateOrCreate(
                ['name' => $category['name']],
                ['department_id' => $department->id]
            );
        }
    }
}
