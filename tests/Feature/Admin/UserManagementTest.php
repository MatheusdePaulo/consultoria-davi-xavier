<?php

namespace Tests\Feature\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Enums\UserRole;
use App\Domain\Core\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const STRONG_PASSWORD = 'Senha@Forte2026';

    public function test_assistant_cannot_manage_users(): void
    {
        $assistant = User::factory()->create();

        $this->actingAs($assistant)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($assistant)->post(route('admin.users.store'), [])->assertForbidden();
    }

    public function test_owner_can_create_a_user_and_the_password_never_reaches_the_audit_log(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Ana Assistente',
            'email' => 'ana@exemplo.test',
            'role' => UserRole::Assistant->value,
            'password' => self::STRONG_PASSWORD,
            'password_confirmation' => self::STRONG_PASSWORD,
        ])->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('email', 'ana@exemplo.test')->firstOrFail();
        $this->assertSame(UserRole::Assistant, $created->role);
        $this->assertTrue(Hash::check(self::STRONG_PASSWORD, $created->password));

        $log = AuditLog::query()->where('event', AuditEvent::UserCreated->value)->firstOrFail();
        $this->assertSame($owner->id, $log->user_id);
        $this->assertStringNotContainsString(self::STRONG_PASSWORD, json_encode($log->properties));
    }

    public function test_weak_password_is_rejected(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->post(route('admin.users.store'), [
            'name' => 'Fraca',
            'email' => 'fraca@exemplo.test',
            'role' => UserRole::Assistant->value,
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'fraca@exemplo.test']);
    }

    public function test_owner_can_deactivate_an_assistant(): void
    {
        $owner = User::factory()->owner()->create();
        $assistant = User::factory()->create();

        $this->actingAs($owner)->put(route('admin.users.update', $assistant), [
            'name' => $assistant->name,
            'email' => $assistant->email,
            'role' => UserRole::Assistant->value,
            'is_active' => '0',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertFalse($assistant->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::UserUpdated->value, 'subject_id' => $assistant->id]);
    }

    public function test_owner_cannot_demote_or_deactivate_themselves(): void
    {
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->put(route('admin.users.update', $owner), [
            'name' => $owner->name,
            'email' => $owner->email,
            'role' => UserRole::Assistant->value,
            'is_active' => '1',
        ])->assertSessionHasErrors('role');

        $this->actingAs($owner)->put(route('admin.users.update', $owner), [
            'name' => $owner->name,
            'email' => $owner->email,
            'role' => UserRole::Owner->value,
            'is_active' => '0',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($owner->fresh()->isOwner());
        $this->assertTrue($owner->fresh()->is_active);
    }
}
