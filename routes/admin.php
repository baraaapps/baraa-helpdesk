<?php

use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TicketCategoryController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect('/agent');
    })->name('index');

    // المستخدمون والأدوار
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');

    // الأقسام
    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');

    // تصنيفات التذاكر
    Route::get('/categories', [TicketCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [TicketCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [TicketCategoryController::class, 'update'])->name('categories.update');

    // الإعدادات
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
});
