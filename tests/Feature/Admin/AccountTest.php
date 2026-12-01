<?php

namespace Tests\Feature\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_changes_own_password_with_the_current_one(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.account.update'), [
            'current_password' => 'password',
            'password' => 'Nova@Senha2026',
            'password_confirmation' => 'Nova@Senha2026',
        ])->assertRedirect(route('admin.account.edit'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('Nova@Senha2026', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::PasswordChanged->value, 'user_id' => $user->id]);
    }

    public function test_wrong_current_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('admin.account.update'), [
            'current_password' => 'errada',
            'password' => 'Nova@Senha2026',
            'password_confirmation' => 'Nova@Senha2026',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
