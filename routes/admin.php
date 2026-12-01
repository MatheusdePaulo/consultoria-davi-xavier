<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Painel administrativo (/painel)
|--------------------------------------------------------------------------
*/
Route::prefix('painel')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('entrar', [LoginController::class, 'create'])->name('login');
        Route::post('entrar', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'active'])->group(function () {
        Route::post('sair', [LoginController::class, 'destroy'])->name('logout');

        Route::get('/', DashboardController::class)->name('dashboard');

        Route::get('conta', [AccountController::class, 'edit'])->name('account.edit');
        Route::put('conta/senha', [AccountController::class, 'update'])->name('account.update');

        Route::resource('usuarios', UserController::class)
            ->only(['index', 'create', 'store', 'edit', 'update'])
            ->parameters(['usuarios' => 'user'])
            ->names('users');

        Route::get('configuracoes', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('configuracoes', [SettingsController::class, 'update'])->name('settings.update');

        Route::get('auditoria', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
