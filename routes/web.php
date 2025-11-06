<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;

// Роуты для админ панели - все admin/* запросы
Route::prefix('admin')->group(function () {
    // Страница входа админки
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('admin.login.form');
    
    // Все остальные роуты админки (SPA)
    Route::get('/{any?}', [AuthController::class, 'showLoginForm'])->where('any', '.*');
});

// Fallback для всех остальных роутов (основной сайт или другие SPA)
Route::get('{any?}', function() {
    return view('application');
})->where('any', '.*');