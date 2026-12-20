<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\Assistant\SalesAssistantController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\Leads\LeadController;
use App\Http\Controllers\Admin\Leads\LeadNoteController;
use App\Http\Controllers\Admin\Leads\LeadSaleController;
use App\Http\Controllers\Admin\Leads\LeadStageController;
use App\Http\Controllers\Admin\Marketing\MarketingPostController;
use App\Http\Controllers\Admin\Marketing\ReviewController;
use App\Http\Controllers\Admin\Marketing\ReviewStatusController;
use App\Http\Controllers\Admin\Metrics\AutomationController;
use App\Http\Controllers\Admin\Metrics\DailyEntryController;
use App\Http\Controllers\Admin\Metrics\MetricsExportController;
use App\Http\Controllers\Admin\Metrics\MetricsImportController;
use App\Http\Controllers\Admin\Privacy\DataRequestController;
use App\Http\Controllers\Admin\Results\ResultAuthorizationController;
use App\Http\Controllers\Admin\Results\ResultController;
use App\Http\Controllers\Admin\Results\ResultFramingController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\Site\ChatbotController;
use App\Http\Controllers\Admin\Site\SiteContentController;
use App\Http\Controllers\Admin\Students\MembershipController;
use App\Http\Controllers\Admin\Students\PaymentController;
use App\Http\Controllers\Admin\Students\PlanController;
use App\Http\Controllers\Admin\Students\StudentController;
use App\Http\Controllers\Admin\Students\StudentPhotoController;
use App\Http\Controllers\Admin\Students\StudentResultController;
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

    // auth.session: trocar a senha derruba as outras sessões e os "manter conectado" de outros aparelhos.
    Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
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

        // Alunos, pagamentos e renovações
        Route::resource('alunos', StudentController::class)->parameters(['alunos' => 'student'])->names('students');
        Route::post('alunos/{student}/periodos', [MembershipController::class, 'store'])->name('students.memberships.store');
        Route::patch('alunos/{student}/periodos/{membership}/valor', [MembershipController::class, 'updatePrice'])->scopeBindings()->name('students.memberships.price');
        Route::post('alunos/{student}/fotos', [StudentPhotoController::class, 'store'])->name('students.photos.store');
        Route::get('alunos/{student}/fotos/{photo}', [StudentPhotoController::class, 'file'])->scopeBindings()->name('students.photos.file');
        Route::delete('alunos/{student}/fotos/{photo}', [StudentPhotoController::class, 'destroy'])->scopeBindings()->name('students.photos.destroy');
        Route::post('alunos/{student}/antes-depois', [StudentResultController::class, 'store'])->name('students.results.store');
        Route::post('parcelas/{payment}/baixa', [PaymentController::class, 'store'])->name('payments.receive');
        Route::delete('parcelas/{payment}/baixa', [PaymentController::class, 'destroy'])->name('payments.revert');
        Route::resource('planos', PlanController::class)->only(['index', 'store', 'update'])->parameters(['planos' => 'plan'])->names('plans');

        // Resultados (antes/depois)
        Route::resource('resultados', ResultController::class)->parameters(['resultados' => 'result'])->names('results');
        Route::get('resultados/{result}/arquivo/{file}', [ResultController::class, 'file'])
            ->whereIn('file', ['antes', 'depois', 'antes-2', 'depois-2', 'montagem', 'termo'])
            ->name('results.file');
        Route::get('resultados/{result}/enquadramento', [ResultFramingController::class, 'edit'])->name('results.framing.edit');
        Route::put('resultados/{result}/enquadramento', [ResultFramingController::class, 'update'])->name('results.framing.update');
        Route::get('resultados/{result}/termo', [ResultController::class, 'term'])->name('results.term');
        Route::post('resultados/{result}/autorizacao', [ResultAuthorizationController::class, 'store'])->name('results.authorization.store');
        Route::delete('resultados/{result}/autorizacao', [ResultAuthorizationController::class, 'destroy'])->name('results.authorization.destroy');
        Route::put('resultados/{result}/situacao', [ResultAuthorizationController::class, 'update'])->name('results.status.update');

        // Marketing e avaliações
        Route::resource('marketing', MarketingPostController::class)->except('show')->parameters(['marketing' => 'post'])->names('marketing');
        Route::resource('avaliacoes', ReviewController::class)->except('show')->parameters(['avaliacoes' => 'review'])->names('reviews');
        Route::put('avaliacoes/{review}/situacao', [ReviewStatusController::class, 'update'])->name('reviews.status.update');
        Route::get('avaliacoes/{review}/foto/{index}', [ReviewController::class, 'photo'])->whereNumber('index')->name('reviews.photo');

        // Pedidos LGPD (site → painel)
        Route::get('pedidos-lgpd', [DataRequestController::class, 'index'])->name('privacy.index');
        Route::get('pedidos-lgpd/{dataRequest}', [DataRequestController::class, 'show'])->name('privacy.show');
        Route::put('pedidos-lgpd/{dataRequest}', [DataRequestController::class, 'update'])->name('privacy.update');

        // Chatbot e conteúdo do site
        Route::get('chatbot', [ChatbotController::class, 'edit'])->name('chatbot.edit');
        Route::put('chatbot', [ChatbotController::class, 'update'])->name('chatbot.update');
        Route::post('chatbot/teste', [ChatbotController::class, 'test'])->middleware('throttle:chat')->name('chatbot.test');
        Route::get('conteudo-do-site', [SiteContentController::class, 'edit'])->name('site.edit');
        Route::put('conteudo-do-site', [SiteContentController::class, 'update'])->name('site.update');

        Route::get('automacao', [AutomationController::class, 'edit'])->name('automation.edit');
        Route::put('automacao/metas', [AutomationController::class, 'updateGoals'])->name('automation.goals.update');
        Route::post('automacao/importar', [MetricsImportController::class, 'store'])->name('automation.import.store');
        Route::put('automacao/importar', [MetricsImportController::class, 'update'])->name('automation.import.update');

        // Assistente de vendas (IA sugere mensagens de WhatsApp). Prompts: só o dono (validado no request).
        Route::get('assistente', [SalesAssistantController::class, 'show'])->name('assistant.show');
        Route::post('assistente', [SalesAssistantController::class, 'suggest'])->middleware('throttle:sales-assistant')->name('assistant.suggest');
        Route::put('assistente/prompts', [SalesAssistantController::class, 'updatePrompts'])->name('assistant.prompts.update');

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
