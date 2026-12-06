<?php

namespace App\Providers;

use App\Models\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // عدّاد التنبيهات غير المقروءة للمستخدم الحالي في كل العروض
        // (شارات الجرس في layouts/app و layouts/admin) — صفر للضيوف،
        // وصفر أيضاً قبل إنشاء جدول notifications (أثناء التثبيت).
        View::composer('*', function ($view) {
            $count = 0;

            if (auth()->check() && Schema::hasTable('notifications')) {
                $count = Notification::query()
                    ->forUser(auth()->id())
                    ->unread()
                    ->count();
            }

            $view->with('unreadNotificationsCount', $count);
        });
    }
}
