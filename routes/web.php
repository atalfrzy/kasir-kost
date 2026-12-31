<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\KantinController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', [KantinController::class, 'index'])->name('home');
Route::post('/transactions', [KantinController::class, 'store'])->middleware('throttle:30,1')->name('transactions.store');
Route::get('/receipt/{invoiceNo}', [KantinController::class, 'receipt'])->middleware('throttle:30,1')->name('receipt');
Route::get('/admin/login', [AuthController::class, 'create'])->middleware('guest')->name('admin.login');
Route::post('/admin/login', [AuthController::class, 'store'])->middleware(['guest', 'throttle:6,1'])->name('admin.login.store');
Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/settings/email', [SettingController::class, 'updateEmail'])->name('settings.email');
    Route::put('/settings/password', [SettingController::class, 'updatePassword'])->name('settings.password');
    Route::resource('products', ProductController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::post('/reports/export', [ReportController::class, 'export'])->name('reports.export');
    Route::get('/whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index');
    Route::post('/whatsapp/{notification}/retry', [WhatsappController::class, 'retry'])->name('whatsapp.retry');
});

Route::get('/cron/whatsapp-retry', function (Request $request) {
    $secret = (string) config('services.cron.secret');
    abort_if($secret === '' || ! hash_equals($secret, (string) $request->bearerToken()), 403);
    Artisan::call('whatsapp:retry');

    return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
});
