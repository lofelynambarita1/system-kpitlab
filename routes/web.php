<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\LoginController;

Route::get('/', function () {
    return redirect()->route('admin.login');
});

// Admin auth routes (no middleware guard to prevent loops)
Route::prefix('admin')->group(function () {
    // Register
    Route::get('/register', [RegisterController::class, 'showRegisterForm'])->name('admin.register');
    Route::post('/register', [RegisterController::class, 'register'])->name('admin.register.store');

    // Login
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [LoginController::class, 'login'])->name('admin.login.store');

    // Logout
    Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('admin.logout');
});

// Legacy short paths for backward compatibility
Route::get('/register', fn() => redirect()->route('admin.register'))->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.store');

Route::get('/login', fn() => redirect()->route('admin.login'))->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.store');

Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// Filament compatibility named routes
Route::get('/admin/filament/login', fn() => redirect()->route('admin.login'))->name('filament.admin.auth.login');
Route::post('/admin/filament/logout', [LoginController::class, 'logout'])->middleware('auth')->name('filament.admin.auth.logout');
