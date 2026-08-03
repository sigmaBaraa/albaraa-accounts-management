<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\SmartInputController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TrashController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/setup', [SetupController::class, 'show'])->name('setup.show');
    Route::post('/setup', [SetupController::class, 'store'])->name('setup.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::resource('transactions', TransactionController::class)->except(['show']);
    Route::resource('contracts', ContractController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::get('/smart-input', [SmartInputController::class, 'index'])->name('smart-input.index');
    Route::post('/smart-input/preview', [SmartInputController::class, 'preview'])->name('smart-input.preview');
    Route::post('/smart-input/confirm', [SmartInputController::class, 'confirm'])->name('smart-input.confirm');

    Route::get('/trash', [TrashController::class, 'index'])->name('trash.index');
    Route::post('/trash/{transaction}/restore', [TrashController::class, 'restore'])->name('trash.restore');
    Route::delete('/trash/{transaction}', [TrashController::class, 'forceDelete'])->name('trash.force-delete');
    Route::get('/audit-logs', AuditLogController::class)->name('audit-logs.index');

    Route::get('/account', [AccountController::class, 'index'])->name('account.index');
    Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
    Route::patch('/account/password', [AccountController::class, 'password'])->name('account.password');

    Route::get('/export.xlsx', ExportController::class)->name('export.xlsx');
});
