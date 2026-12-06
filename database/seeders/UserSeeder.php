<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $support = Department::where('name', 'الدعم الفني')->first();
        $billing = Department::where('name', 'الفوترة والاشتراكات')->first();
        $sales = Department::where('name', 'المبيعات')->first();

        $users = [
            [
                'name' => 'مدير النظام',
                'email' => 'admin@baraaapps.com',
                'password' => 'admin123',
                'role' => 'admin',
                'department_id' => null,
                'avatar_color' => '#0b2540',
            ],
            [
                'name' => 'أحمد الوكيل',
                'email' => 'agent@baraaapps.com',
                'password' => 'agent123',
                'role' => 'agent',
                'department_id' => $support?->id,
                'avatar_color' => '#14b8a6',
            ],
            [
                'name' => 'سارة الوكيلة',
                'email' => 'agent2@baraaapps.com',
                'password' => 'agent123',
                'role' => 'agent',
                'department_id' => $billing?->id,
                'avatar_color' => '#0ea5a4',
            ],
            [
                'name' => 'خالد العميل',
                'email' => 'customer@baraaapps.com',
                'password' => 'customer123',
                'role' => 'customer',
                'department_id' => null,
                'avatar_color' => '#0284c7',
            ],
            [
                'name' => 'نورة العميلة',
                'email' => 'customer2@baraaapps.com',
                'password' => 'customer123',
                'role' => 'customer',
                'department_id' => null,
                'avatar_color' => '#d97706',
            ],
            [
                'name' => 'محمد المبيعات',
                'email' => 'sales@baraaapps.com',
                'password' => 'agent123',
                'role' => 'agent',
                'department_id' => $sales?->id,
                'avatar_color' => '#6d28d9',
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make($data['password']),
                    'role' => $data['role'],
                    'department_id' => $data['department_id'],
                    'avatar_color' => $data['avatar_color'],
                ]
            );
        }
    }
}
