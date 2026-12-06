<?php

use App\Http\Controllers\KbController;
use Illuminate\Support\Facades\Route;

// قاعدة المعرفة — عامة، بدون تسجيل دخول (Worker 3)
Route::get('/kb', [KbController::class, 'index'])->name('kb.index');
Route::get('/kb/search', [KbController::class, 'search'])->name('kb.search');
Route::get('/kb/article/{slug}', [KbController::class, 'article'])->name('kb.article');
Route::post('/kb/article/{article}/vote', [KbController::class, 'vote'])->name('kb.vote');
Route::get('/kb/{categorySlug}', [KbController::class, 'category'])->name('kb.category');
