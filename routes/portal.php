<?php

use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// بوابة العميل (Worker 3)
Route::middleware(['auth', 'role:customer,admin,agent'])->group(function () {
    Route::get('/portal', [PortalController::class, 'index'])->name('portal.index');
    Route::get('/portal/tickets/create', [PortalController::class, 'create'])->name('portal.tickets.create');
    Route::post('/portal/tickets', [PortalController::class, 'store'])->name('portal.tickets.store');
    Route::get('/portal/tickets/{ticket}', [PortalController::class, 'show'])->name('portal.tickets.show');
    Route::post('/portal/tickets/{ticket}/reply', [PortalController::class, 'reply'])->name('portal.tickets.reply');
    Route::post('/portal/tickets/{ticket}/rate', [PortalController::class, 'rate'])->name('portal.tickets.rate');
});
