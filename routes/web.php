<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TransactionController;

// 1. PUBLIC ROUTES (Login)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// 2. PROTECTED ROUTES (Dashboard & Transactions)
// Middleware 'auth' ensures only logged-in users can enter
Route::middleware(['auth'])->group(function () {
    
    // Redirect root URL to dashboard or login
    Route::get('/', function () {
        return redirect()->route('dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/web/transaction', [TransactionController::class, 'webStore'])->name('transaction.web');
});