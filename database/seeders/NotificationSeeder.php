<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Seeder;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@baraaapps.com')->first();
        $agent = User::where('email', 'agent@baraaapps.com')->first();

        if ($admin) {
            Notification::notify(
                $admin->id,
                'ticket_created',
                'تذكرة جديدة: لا أستطيع تسجيل الدخول',
                'أنشأ العميل خالد تذكرة جديدة بعنوان «لا أستطيع تسجيل الدخول».',
                '/agent/tickets'
            );

            Notification::notify(
                $admin->id,
                'sla_breach',
                'تجاوز SLA في التذكرة TKT-2026-0004',
                'تجاوزت التذكرة «خطأ 500 عند رفع ملف» موعد أول استجابة.',
                '/agent/tickets'
            );
        }

        if ($agent) {
            Notification::notify(
                $agent->id,
                'ticket_assigned',
                'تم إسناد تذكرة إليك: تم خصم مبلغ مرتين من بطاقتي',
                'أُسندت إليك تذكرة جديدة من قسم الفوترة والاشتراكات.',
                '/agent/tickets'
            );

            Notification::notify(
                $agent->id,
                'sla_breach',
                'تجاوز SLA في التذكرة TKT-2026-0007',
                'تجاوزت التذكرة «طلب استرداد لاشتراك شهري» موعد الحل.',
                '/agent/tickets'
            );

            // تنبيه مقروء كمثال على السجل.
            Notification::create([
                'user_id' => $agent->id,
                'type' => 'ticket_created',
                'title' => 'تذكرة جديدة: كيف أغيّر خطة الاشتراك؟',
                'body' => 'أنشأت العميلة نورة تذكرة جديدة.',
                'link' => '/agent/tickets',
                'is_read' => true,
            ]);
        }
    }
}
