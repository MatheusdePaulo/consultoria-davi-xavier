<?php

namespace Tests\Feature\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_sensitive_keys_are_removed_before_saving(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $log = app(AuditLogger::class)->record(AuditEvent::UserUpdated, $user, [
            'name' => ['from' => 'A', 'to' => 'B'],
            'password' => 'segredo',
            'nested' => ['weight' => 82.5, 'kept' => true],
        ]);

        $this->assertSame(['name' => ['from' => 'A', 'to' => 'B'], 'nested' => ['kept' => true]], $log->properties);
    }

    public function test_only_the_owner_sees_the_audit_log(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.audit.index'))->assertForbidden();

        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);
        app(AuditLogger::class)->record(AuditEvent::SettingsUpdated);

        $this->get(route('admin.audit.index', ['event' => AuditEvent::SettingsUpdated->value]))
            ->assertOk()
            ->assertSee('Alterou configurações');
    }
}
