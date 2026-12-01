<?php

namespace Tests\Feature\Admin;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\Settings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'company' => [
                'name' => 'TEAM DXavier',
                'owner_name' => 'Davi Xavier',
                'domain' => 'davirxavier.com',
                'whatsapp' => '+55 85 99999-0000',
                'instagram' => '@teamdxavier',
                'email' => 'contato@exemplo.test',
                'cnpj' => '',
                'professional_registry' => '',
            ],
            'compliance' => [
                'results_disclaimer' => 'Resultados variam de pessoa para pessoa.',
                'testimonials_disclaimer' => 'Depoimentos publicados com autorização.',
                'chatbot_disclaimer' => 'Sou uma IA e posso errar.',
                'forbidden_words' => "nutricionista\nGarantido, treino",
            ],
            'metrics' => ['week_ranges' => '1-7,8-14,15-21,22-fim'],
        ];
    }

    public function test_assistant_cannot_see_or_change_settings(): void
    {
        $assistant = User::factory()->create();

        $this->actingAs($assistant)->get(route('admin.settings.edit'))->assertForbidden();
        $this->actingAs($assistant)->put(route('admin.settings.update'), $this->validPayload())->assertForbidden();
    }

    public function test_settings_page_shows_the_defaults(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('1-4,5-11,12-18,19-25,26-fim');
    }

    public function test_owner_updates_settings_and_the_change_is_audited(): void
    {
        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.settings.update'), $this->validPayload())
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHasNoErrors();

        $settings = app(Settings::class);
        $this->assertSame('+55 85 99999-0000', $settings->get('company.whatsapp'));
        $this->assertSame(['nutricionista', 'garantido', 'treino'], $settings->get('compliance.forbidden_words'));
        $this->assertSame('1-7,8-14,15-21,22-fim', $settings->get('metrics.week_ranges'));
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::SettingsUpdated->value]);
    }

    public function test_invalid_week_ranges_are_rejected(): void
    {
        $payload = $this->validPayload();
        $payload['metrics']['week_ranges'] = '1-4,6-11,12-fim';

        $this->actingAs(User::factory()->owner()->create())
            ->put(route('admin.settings.update'), $payload)
            ->assertSessionHasErrors('metrics.week_ranges');
    }
}
