<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['name' => 'الدعم الفني', 'description' => 'المشاكل التقنية والأعطال واستكشاف الأخطاء.'],
            ['name' => 'الفوترة والاشتراكات', 'description' => 'الفواتير والمدفوعات والاسترداد وتغيير الخطط.'],
            ['name' => 'المبيعات', 'description' => 'الاستفسارات عن المنتجات والخطط وطلبات الميزات الجديدة.'],
            ['name' => 'الحسابات', 'description' => 'إدارة الحساب وتسجيل الدخول والأمان والصلاحيات.'],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(['name' => $department['name']], $department);
        }
    }
}
