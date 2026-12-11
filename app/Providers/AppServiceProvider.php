<?php

namespace App\Providers;

use App\Domain\Site\SiteContent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::resourceVerbs(['create' => 'novo', 'edit' => 'editar']);

        $this->configureProduction();
        $this->configurePasswords();
        $this->configureGates();
        $this->configureRateLimits();
        $this->configureViews();
    }

    /**
     * Páginas legais: dados da empresa (Configurações) e a data da versão da política.
     */
    private function configureViews(): void
    {
        View::composer('pages.legal.*', function (\Illuminate\View\View $view): void {
            $view->with([
                'company' => $this->app->make(SiteContent::class)->company(),
                'updatedAt' => CarbonImmutable::parse(config('dxavier.privacy.policy_updated_at'))->format('d/m/Y'),
            ]);
        });
    }

    /**
     * Chat público: limita o custo da IA e o spam de leads por IP.
     */
    /**
     * Em produção: links sempre em https e bloqueio de comandos que apagam o banco (migrate:fresh, db:wipe...).
     */
    private function configureProduction(): void
    {
        $isProduction = $this->app->isProduction();

        URL::forceHttps($isProduction);
        DB::prohibitDestructiveCommands($isProduction);
    }

    private function configureRateLimits(): void
    {
        RateLimiter::for('chat', fn (Request $request): array => [
            Limit::perMinute(12)->by($request->ip()),
            Limit::perDay(150)->by($request->ip()),
        ]);

        RateLimiter::for('chat-lead', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('data-request', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        // Assistente de vendas do painel: cada pedido gasta cota do Gemini (gratuito tem limite por minuto e por dia).
        RateLimiter::for('sales-assistant', fn (Request $request): array => [
            Limit::perMinute(6)->by('assistant:'.$request->user()?->id),
            Limit::perDay(200)->by('assistant:'.$request->user()?->id),
        ]);
    }

    /**
     * Senha forte no painel: 10+ caracteres, maiúscula, minúscula, número e símbolo.
     * Em produção também recusa senhas que já vazaram na internet.
     */
    private function configurePasswords(): void
    {
        Password::defaults(function (): Password {
            $rule = Password::min(10)->letters()->mixedCase()->numbers()->symbols();

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });
    }

    /**
     * Perfis: owner (Davi) vê tudo; assistant não vê financeiro, usuários, configurações nem auditoria.
     */
    private function configureGates(): void
    {
        Gate::define('access-finance', fn (User $user): bool => $user->isOwner());
        Gate::define('manage-settings', fn (User $user): bool => $user->isOwner());
        Gate::define('view-audit-log', fn (User $user): bool => $user->isOwner());
        Gate::define('handle-data-requests', fn (User $user): bool => $user->isOwner());
    }
}
