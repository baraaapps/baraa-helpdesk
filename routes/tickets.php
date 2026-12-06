<?php

use App\Http\Controllers\Agent\MacroController;
use App\Http\Controllers\Agent\TicketController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'role:admin,agent'])->prefix('agent')->name('agent.')->group(function () {
    // لوحة تحكم الوكيل
    Route::get('/', [TicketController::class, 'dashboard'])->name('dashboard');

    // التذاكر
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])->name('tickets.create');
    Route::post('/tickets/create', [TicketController::class, 'store'])->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('/tickets/{ticket}/reply', [TicketController::class, 'reply'])->name('tickets.reply');
    Route::post('/tickets/{ticket}/status', [TicketController::class, 'changeStatus'])->name('tickets.status');
    Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])->name('tickets.assign');
    Route::post('/tickets/{ticket}/note', [TicketController::class, 'note'])->name('tickets.note');

    // الردود الجاهزة (ماكرو)
    Route::get('/macros', [MacroController::class, 'index'])->name('macros.index');
    Route::post('/macros', [MacroController::class, 'store'])->name('macros.store');
    Route::put('/macros/{macro}', [MacroController::class, 'update'])->name('macros.update');
    Route::delete('/macros/{macro}', [MacroController::class, 'destroy'])->name('macros.destroy');
});
