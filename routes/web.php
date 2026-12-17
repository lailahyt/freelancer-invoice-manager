<?php

use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BusinessSettingsController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

// Only for visitors who are not logged in.
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::post('/demo-login', DemoLoginController::class)->name('demo.login');
});

// Only for logged-in users.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('clients', ClientController::class)->except('show');

    // Placeholder page. It is replaced by a real controller in a later stage.
    Route::view('/invoices', 'invoices.index')->name('invoices.index');

    Route::get('/settings', [BusinessSettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [BusinessSettingsController::class, 'update'])->name('settings.update');
});
