<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_pages_render(): void
    {
        $owner = User::factory()->owner()->create(['name' => 'Davi Xavier']);
        $assistant = User::factory()->create();
        $this->actingAs($owner);

        $this->get(route('admin.dashboard', ['mes' => '2026-04']))->assertOk()->assertSee('Abril de 2026')->assertSee('Administração');
        $this->get(route('admin.users.index'))->assertOk()->assertSee($assistant->email);
        $this->get(route('admin.users.create'))->assertOk()->assertSee('Novo usuário');
        $this->get(route('admin.users.edit', $assistant))->assertOk()->assertSee('Pode acessar o painel');
        $this->get(route('admin.account.edit'))->assertOk()->assertSee('Trocar senha');
        $this->get(route('admin.leads.index'))->assertOk()->assertSee('Leads & FUP');
        $this->get(route('admin.leads.create'))->assertOk()->assertSee('Etapa inicial');
        $this->get(route('admin.daily-entries.edit'))->assertOk()->assertSee('Faturamento de caixa');
        $this->get(route('admin.automation.edit'))->assertOk()->assertSee('Importar planilha antiga');
    }

    public function test_assistant_does_not_see_the_administration_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Administração')
            ->assertDontSee(route('admin.settings.edit'))
            ->assertDontSee(route('admin.automation.edit'))
            ->assertDontSee('Fat. Caixa');
    }
}
