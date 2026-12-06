<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
})->name('home');

// ملفات المسارات حسب الملكية (Worker 1 يملك web.php و auth.php و admin.php):
require __DIR__.'/auth.php';
require __DIR__.'/admin.php';

// ملفات تُضاف بواسطة العمال الآخرين عند اكتمالها (لا تُنشئ ملفات فارغة لها):
// require __DIR__.'/tickets.php';   // Worker 2 — لوحة الوكيل والتذاكر
require __DIR__.'/tickets.php';
// require __DIR__.'/kb.php';        // Worker 3 — قاعدة المعرفة العامة
require __DIR__.'/kb.php';
// require __DIR__.'/portal.php';    // Worker 3 — بوابة العميل
require __DIR__.'/portal.php';
require __DIR__.'/reports.php';   // Worker 4 — التقارير والتنبيهات
