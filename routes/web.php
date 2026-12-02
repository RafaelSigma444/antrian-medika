<?php

use App\Http\Controllers\AdminQueueController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PublicQueueController;
use Illuminate\Support\Facades\Route;

// Halaman Publik & API Realtime
Route::get('/', [PublicQueueController::class, 'index'])->name('public.index');
Route::get('/api/antrian', [PublicQueueController::class, 'status'])->name('public.status');
Route::post('/ambil-antrian', [PublicQueueController::class, 'takeTicket'])->name('public.take');

// Autentikasi Admin
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Panel Admin (Dilindungi Middleware Auth)
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminQueueController::class, 'index'])->name('dashboard');
    Route::post('/next', [AdminQueueController::class, 'next'])->name('next');
    Route::post('/prev', [AdminQueueController::class, 'prev'])->name('prev');
    Route::post('/recall', [AdminQueueController::class, 'recall'])->name('recall');
    Route::post('/store', [AdminQueueController::class, 'store'])->name('store');
    Route::post('/reset', [AdminQueueController::class, 'reset'])->name('reset');
});