<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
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

        $this->configurePasswords();
        $this->configureGates();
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
    }
}
