<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $service = new TicketService;

        $admin = User::where('email', 'admin@baraaapps.com')->firstOrFail();
        $agentSupport = User::where('email', 'agent@baraaapps.com')->firstOrFail();
        $agentBilling = User::where('email', 'agent2@baraaapps.com')->firstOrFail();
        $agentSales = User::where('email', 'sales@baraaapps.com')->firstOrFail();
        $customer1 = User::where('email', 'customer@baraaapps.com')->firstOrFail();
        $customer2 = User::where('email', 'customer2@baraaapps.com')->firstOrFail();

        $cat = fn (string $name) => TicketCategory::where('name', $name)->firstOrFail();

        $tickets = [
            [
                'subject' => 'لا أستطيع تسجيل الدخول',
                'category' => 'مشكلة في الحساب', 'priority' => 'normal', 'status' => 'open',
                'customer' => $customer1, 'agent' => $admin, 'daysAgo' => 1,
                'replies' => [
                    [$customer1, 'أحاول تسجيل الدخول منذ الصباح وتظهر لي رسالة «بيانات الدخول غير صحيحة» رغم أنني متأكد من كلمة المرور.'],
                    [$admin, 'شكراً لتواصلك معنا. جرّب إعادة تعيين كلمة المرور من صفحة تسجيل الدخول، وأخبرنا بالنتيجة.'],
                    [$customer1, 'جرّبت إعادة التعيين ولم يصلني بريد الاسترداد حتى الآن.'],
                ],
            ],
            [
                'subject' => 'خطأ 500 عند رفع ملف',
                'category' => 'مشكلة تقنية', 'priority' => 'high', 'status' => 'open',
                'customer' => $customer2, 'agent' => $agentSupport, 'daysAgo' => 2,
                'breached_first_response' => true,
                'replies' => [
                    [$customer2, 'عند رفع ملف PDF بحجم 3 ميجا تظهر صفحة خطأ 500. جرّبت من متصفحين مختلفين ونفس المشكلة.'],
                    [$customer2, 'أرفقت لقطة من سجل الخطأ للاطلاع. المشكلة تؤثر على عمل الفريق كاملاً.'],
                ],
                'attachment' => true,
            ],
            [
                'subject' => 'أريد إضافة مستخدم جديد لفريقي',
                'category' => 'طلب ميزة جديدة', 'priority' => 'low', 'status' => 'open',
                'customer' => $customer1, 'agent' => $agentSales, 'daysAgo' => 3,
                'replies' => [
                    [$customer1, 'هل يمكن إضافة مستخدم جديد إلى فريقي من لوحة التحكم أم أحتاج إلى التواصل معكم؟'],
                    [$agentSales, 'نعم يمكنك ذلك من قسم «الفريق» في الإعدادات، وسأرسل لك شرحاً مصوراً للخطوات.'],
                ],
            ],
            [
                'subject' => 'كيف أغيّر خطة الاشتراك؟',
                'category' => 'استفسار عن الفاتورة', 'priority' => 'normal', 'status' => 'in_progress',
                'customer' => $customer2, 'agent' => $agentBilling, 'daysAgo' => 4,
                'replies' => [
                    [$customer2, 'أرغب في الترقية من الخطة الشهرية إلى السنوية، هل يتم احتساب الفرق تلقائياً؟'],
                    [$agentBilling, 'نعم، عند الترقية يتم احتساب المبلغ المتبقي من خطتك الحالية كرصيد. هل أتابع إجراءات الترقية لك؟'],
                    [$customer2, 'نعم تفضّل، أريد الخطة السنوية.'],
                ],
            ],
            [
                'subject' => 'الموقع لا يعمل منذ الصباح',
                'category' => 'مشكلة تقنية', 'priority' => 'urgent', 'status' => 'in_progress',
                'customer' => $customer1, 'agent' => $agentSupport, 'daysAgo' => 1,
                'overdue' => true,
                'replies' => [
                    [$customer1, 'موقعنا متوقف تماماً منذ الساعة 9 صباحاً ويظهر خطأ في الاتصال بالخادم.'],
                    [$agentSupport, 'نعتذر عن ذلك، فريق البنية التحتية يعمل على المشكلة الآن وسنحدّثك فور الحل.'],
                    [$agentSupport, 'ملاحظة داخلية: المشكلة من مزود الاستضافة، تم فتح تذكرة تصعيد لديهم.', true],
                    [$customer1, 'شكراً، هل من تحديث؟ ما زال الموقع متوقفاً.'],
                ],
            ],
            [
                'subject' => 'لا أستطيع تغيير كلمة المرور',
                'category' => 'مشكلة في الحساب', 'priority' => 'normal', 'status' => 'in_progress',
                'customer' => $customer2, 'agent' => $admin, 'daysAgo' => 2,
                'replies' => [
                    [$customer2, 'عند محاولة تغيير كلمة المرور من الإعدادات لا يتم حفظ التغيير.'],
                    [$admin, 'هل تظهر لك أي رسالة خطأ؟ جرّب مسح ذاكرة المتصفح المؤقتة ثم المحاولة مجدداً.'],
                ],
            ],
            [
                'subject' => 'طلب استرداد لاشتراك شهري',
                'category' => 'طلب استرداد', 'priority' => 'normal', 'status' => 'waiting',
                'customer' => $customer1, 'agent' => $agentBilling, 'daysAgo' => 5,
                'replies' => [
                    [$customer1, 'أرغب في استرداد اشتراك هذا الشهر لأن الخدمة لم تكن تعمل لديّ طوال الأسبوع.'],
                    [$agentBilling, 'تم استلام طلبك. نحتاج إلى رقم العملية البنكية الأخيرة لإتمام الاسترداد.'],
                ],
            ],
            [
                'subject' => 'تم خصم مبلغ مرتين من بطاقتي',
                'category' => 'استفسار عن الفاتورة', 'priority' => 'low', 'status' => 'waiting',
                'customer' => $customer2, 'agent' => $agentBilling, 'daysAgo' => 6,
                'replies' => [
                    [$customer2, 'لاحظت خصم مبلغ الاشتراك مرتين هذا الشهر، أرجو مراجعة الفواتير.'],
                    [$agentBilling, 'نعتذر عن ذلك. هل يمكنك إرفاق كشف حساب يوضح الخصم المكرر؟'],
                    [$customer2, 'أرفقت صورة من كشف الحساب.'],
                ],
            ],
            [
                'subject' => 'النسخ الاحتياطي لا يعمل',
                'category' => 'مشكلة تقنية', 'priority' => 'high', 'status' => 'on_hold',
                'customer' => $customer1, 'agent' => $agentSupport, 'daysAgo' => 7,
                'replies' => [
                    [$customer1, 'النسخ الاحتياطي التلقائي توقف منذ أسبوع ولا تصلني إشعارات اكتماله.'],
                    [$agentSupport, 'نحقق في المشكلة مع فريق الخوادم.'],
                    [$agentSupport, 'ملاحظة داخلية: بانتظار تحديث مزود التخزين السحابي قبل المتابعة.', true],
                ],
            ],
            [
                'subject' => 'بطء في تحميل الصفحة',
                'category' => 'مشكلة تقنية', 'priority' => 'normal', 'status' => 'resolved',
                'customer' => $customer2, 'agent' => $agentSupport, 'daysAgo' => 8,
                'csat' => [5, 'خدمة ممتازة وسريعة، شكراً لكم.'],
                'replies' => [
                    [$customer2, 'صفحات الموقع تتحمل ببطء شديد منذ أمس.'],
                    [$agentSupport, 'تم تحسين التخزين المؤقت وضغط الصور. جرّب الآن وأخبرنا بالنتيجة.'],
                    [$customer2, 'أصبح التحميل سريعاً الآن، شكراً.'],
                ],
            ],
            [
                'subject' => 'إضافة تصدير التقارير إلى Excel',
                'category' => 'طلب ميزة جديدة', 'priority' => 'low', 'status' => 'resolved',
                'customer' => $customer1, 'agent' => $agentSales, 'daysAgo' => 10,
                'csat' => [4, 'تم تنفيذ الطلب بسرعة، أتمنى إضافة PDF أيضاً.'],
                'replies' => [
                    [$customer1, 'هل يمكن إضافة زر لتصدير التقارير إلى ملف Excel؟'],
                    [$agentSales, 'تمت إضافة الميزة في التحديث الأخير، ستجدها في صفحة التقارير.'],
                ],
            ],
            [
                'subject' => 'فاتورة شهر نوفمبر غير واضحة',
                'category' => 'استفسار عن الفاتورة', 'priority' => 'normal', 'status' => 'resolved',
                'customer' => $customer2, 'agent' => $agentBilling, 'daysAgo' => 9,
                'replies' => [
                    [$customer2, 'فاتورة نوفمبر تحتوي على بند «خدمات إضافية» لا أعرف مصدره.'],
                    [$agentBilling, 'هذا البند يخص تفعيل النسخ الاحتياطي الإضافي الذي طلبته في أكتوبر. أرسلت لك تفاصيله.'],
                    [$customer2, 'وضحت الصورة الآن، شكراً.'],
                ],
            ],
            [
                'subject' => 'تفعيل المصادقة الثنائية',
                'category' => 'مشكلة في الحساب', 'priority' => 'normal', 'status' => 'closed',
                'customer' => $customer1, 'agent' => $admin, 'daysAgo' => 12,
                'replies' => [
                    [$customer1, 'أريد تفعيل المصادقة الثنائية لحسابي.'],
                    [$admin, 'يمكنك تفعيلها من الإعدادات ← الأمان ← المصادقة الثنائية، باستخدام تطبيق Google Authenticator.'],
                    [$customer1, 'تم التفعيل بنجاح، شكراً.'],
                ],
            ],
            [
                'subject' => 'سؤال عن سياسة الخصوصية',
                'category' => 'أخرى', 'priority' => 'low', 'status' => 'closed',
                'customer' => $customer2, 'agent' => $agentSupport, 'daysAgo' => 14,
                'replies' => [
                    [$customer2, 'هل يتم مشاركة بياناتي مع أي طرف ثالث؟'],
                    [$agentSupport, 'لا، بياناتك لا تُشارك مع أي طرف ثالث وفق سياسة الخصوصية لدينا.'],
                ],
            ],
        ];

        foreach ($tickets as $data) {
            $ticket = $service->createTicket([
                'category_id' => $cat($data['category'])->id,
                'subject' => $data['subject'],
                'priority' => $data['priority'],
                'agent_id' => $data['agent']->id,
                'source' => 'portal',
            ], $data['customer']);

            $firstReply = null;

            foreach ($data['replies'] as $reply) {
                [$user, $body, $internal] = array_pad($reply, 3, false);
                $created = $service->addReply($ticket->fresh(), $user, $body, (bool) $internal);
                $firstReply ??= $created;
            }

            $ticket = $ticket->fresh();

            $final = [
                'status' => $data['status'],
                'created_at' => now()->subDays($data['daysAgo'])->setTime(10, 0),
            ];

            if (in_array($data['status'], ['resolved', 'closed'], true)) {
                $final['resolved_at'] = now()->subDays($data['daysAgo'] - 1)->setTime(14, 30);
            }

            if ($data['status'] === 'closed') {
                $final['closed_at'] = now()->subDays($data['daysAgo'] - 1)->setTime(16, 0);
            }

            if (! empty($data['breached_first_response'])) {
                $final['first_response_at'] = null;
                $final['first_response_due_at'] = now()->subHours(2);
                $final['sla_first_response_breached'] = true;
            }

            if (! empty($data['overdue'])) {
                $final['resolution_due_at'] = now()->subHour();
                $final['sla_resolution_breached'] = true;
            }

            if (! empty($data['csat'])) {
                $final['csat_rating'] = $data['csat'][0];
                $final['csat_comment'] = $data['csat'][1];
            }

            $ticket->update($final);

            if (! empty($data['attachment']) && $firstReply) {
                $path = 'attachments/seeded-error-log.txt';
                Storage::disk('public')->put($path, "سجل خطأ تجريبي مرفق مع التذكرة {$ticket->number}\nHTTP 500 on file upload — seeded placeholder.\n");

                TicketAttachment::create([
                    'ticket_id' => $ticket->id,
                    'reply_id' => $firstReply->id,
                    'user_id' => $data['customer']->id,
                    'original_name' => 'error-log.txt',
                    'path' => $path,
                    'mime' => 'text/plain',
                    'size' => Storage::disk('public')->size($path),
                ]);
            }
        }
    }
}
