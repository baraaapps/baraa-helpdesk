<?php

use App\Http\Controllers\Agent\NotificationController;
use App\Http\Controllers\Agent\ReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,agent'])->prefix('agent')->name('agent.')->group(function () {
    // التقارير
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');

    // التنبيهات
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');
});
