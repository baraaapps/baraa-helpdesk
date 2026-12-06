<?php

namespace Database\Seeders;

use App\Models\Macro;
use App\Models\TicketCategory;
use App\Models\User;
use Illuminate\Database\Seeder;

class MacroSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@baraaapps.com')->firstOrFail();

        $cat = fn (string $name) => TicketCategory::where('name', $name)->first()?->id;

        $macros = [
            [
                'title' => 'شكراً لتواصلك معنا',
                'body' => "شكراً لتواصلك معنا.\n\nتم استلام طلبك بنجاح وسيقوم فريق الدعم بمراجعته والرد عليك في أقرب وقت ممكن.\n\nفريق دعم براعة",
                'category_id' => null,
            ],
            [
                'title' => 'نحتاج مزيداً من التفاصيل',
                'body' => "شكراً لتواصلك معنا.\n\nحتى نتمكن من مساعدتك بشكل أفضل، نرجو منك تزويدنا بالتفاصيل التالية:\n- وصف دقيق للمشكلة وخطوات حدوثها.\n- لقطة شاشة توضح الخطأ إن أمكن.\n- المتصفح والجهاز المستخدم.\n\nبانتظار ردك.",
                'category_id' => $cat('مشكلة تقنية'),
            ],
            [
                'title' => 'تم تحويل طلبك إلى القسم المختص',
                'body' => "شكراً لتواصلك معنا.\n\nتم تحويل طلبك إلى القسم المختص وسيتواصل معك أحد الزملاء قريباً لمتابعة الموضوع.\n\nفريق دعم براعة",
                'category_id' => null,
            ],
            [
                'title' => 'تم حل المشكلة',
                'body' => "يسعدنا إخبارك بأنه تم حل المشكلة بنجاح.\n\nنرجو منك تجربة الخدمة الآن وإخبارنا إذا واجهت أي مشكلة أخرى.\n\nشكراً لثقتك بنا، فريق دعم براعة",
                'category_id' => $cat('مشكلة تقنية'),
            ],
            [
                'title' => 'طلب استرداد — إجراءات المتابعة',
                'body' => "شكراً لتواصلك معنا بخصوص طلب الاسترداد.\n\nتم استلام طلبك وسيتم مراجعته خلال 3 أيام عمل، وسيتم تحويل المبلغ إلى نفس وسيلة الدفع خلال 5 إلى 7 أيام عمل بعد الموافقة.\n\nسنُعلمك فور إتمام الإجراء.",
                'category_id' => $cat('طلب استرداد'),
            ],
        ];

        foreach ($macros as $macro) {
            Macro::updateOrCreate(
                ['title' => $macro['title']],
                [
                    'body' => $macro['body'],
                    'category_id' => $macro['category_id'],
                    'created_by' => $admin->id,
                ]
            );
        }
    }
}
