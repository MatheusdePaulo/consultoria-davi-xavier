<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Leads\LeadController;
use App\Http\Controllers\Admin\Leads\LeadNoteController;
use App\Http\Controllers\Admin\Leads\LeadSaleController;
use App\Http\Controllers\Admin\Leads\LeadStageController;
use App\Http\Controllers\Admin\Metrics\AutomationController;
use App\Http\Controllers\Admin\Metrics\DailyEntryController;
use App\Http\Controllers\Admin\Metrics\MetricsExportController;
use App\Http\Controllers\Admin\Metrics\MetricsImportController;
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

        // Leads & FUP
        Route::resource('leads', LeadController::class);
        Route::post('leads/{lead}/etapa', [LeadStageController::class, 'store'])->name('leads.stage.store');
        Route::delete('leads/{lead}/etapa', [LeadStageController::class, 'destroy'])->name('leads.stage.destroy');
        Route::post('leads/{lead}/anotacoes', [LeadNoteController::class, 'store'])->name('leads.notes.store');
        Route::post('leads/{lead}/vendas', [LeadSaleController::class, 'store'])->name('leads.sales.store');

        // Métricas
        Route::get('registro-do-dia', [DailyEntryController::class, 'edit'])->name('daily-entries.edit');
        Route::put('registro-do-dia/{date}', [DailyEntryController::class, 'update'])
            ->where('date', '\d{4}-\d{2}-\d{2}')
            ->name('daily-entries.update');
        Route::get('relatorio.{format}', MetricsExportController::class)->name('reports.month');

        Route::get('automacao', [AutomationController::class, 'edit'])->name('automation.edit');
        Route::put('automacao/metas', [AutomationController::class, 'updateGoals'])->name('automation.goals.update');
        Route::put('automacao/mensagens', [AutomationController::class, 'updateTemplates'])->name('automation.templates.update');
        Route::post('automacao/importar', [MetricsImportController::class, 'store'])->name('automation.import.store');
        Route::put('automacao/importar', [MetricsImportController::class, 'update'])->name('automation.import.update');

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
