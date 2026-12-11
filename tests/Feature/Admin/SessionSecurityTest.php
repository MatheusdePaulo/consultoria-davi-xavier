<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_keeps_the_user_connected_for_90_days_by_default(): void
    {
        $this->get(route('admin.login'))->assertSee('name="remember" value="1" checked', false);

        $user = User::factory()->create();
        $response = $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => '1']);

        $cookie = collect($response->headers->getCookies())->first(fn ($cookie) => $cookie->getName() === Auth::guard('web')->getRecallerName());
        $this->assertNotNull($cookie);
        $this->assertEqualsWithDelta(now()->addDays(90)->getTimestamp(), $cookie->getExpiresTime(), 120);
    }

    public function test_password_reset_by_the_owner_signs_the_user_out(): void
    {
        $assistant = User::factory()->create();
        $this->post(route('admin.login.store'), ['email' => $assistant->email, 'password' => 'password']);
        $this->get(route('admin.dashboard'))->assertOk();

        $assistant->forceFill(['password' => 'Outra@Senha2026'])->save();
        $this->app['auth']->forgetGuards(); // cada requisição real recarrega o usuário do banco

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_changing_your_own_password_keeps_you_signed_in_on_this_device(): void
    {
        $user = User::factory()->create();
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password']);

        $this->put(route('admin.account.update'), [
            'current_password' => 'password',
            'password' => 'Nova@Senha2026',
            'password_confirmation' => 'Nova@Senha2026',
        ])->assertSessionHasNoErrors();

        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_production_blocks_commands_that_wipe_the_database(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        (new AppServiceProvider($this->app))->boot();

        $this->artisan('migrate:fresh', ['--force' => true])->assertFailed();

        $this->app->detectEnvironment(fn (): string => 'testing');
        (new AppServiceProvider($this->app))->boot();
    }
}
