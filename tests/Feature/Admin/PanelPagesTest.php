<?php

namespace Tests\Feature\Admin;

use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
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
        $this->get(route('admin.automation.edit', ['mes' => '2026-02']))
            ->assertOk()
            ->assertSee('Importar planilha antiga')
            ->assertDontSee('Mensagens-modelo')                                   // as mensagens ficam com a Assistente de vendas
            ->assertSee('Como mudar')
            ->assertSeeInOrder(['Sem. 4', 'dias 19 a 25', 'Sem. 5', 'dias 26 a 28']);   // "fim" = último dia de fevereiro
        $this->get(route('admin.settings.edit'))->assertOk()->assertSee('Termo de autorização de imagem');
        $this->get(route('admin.students.index'))->assertOk()->assertSee('Renovações')->assertSee('Em atraso');
        $this->get(route('admin.students.create'))->assertOk()->assertSee('Novo aluno');
        $this->get(route('admin.plans.index'))->assertOk()->assertSee('Novo plano');
        $this->get(route('admin.results.index'))->assertOk()->assertSee('Novo antes/depois');
        $this->get(route('admin.results.create'))->assertOk()->assertSee('Salvar rascunho');
        $this->get(route('admin.marketing.index'))->assertOk()->assertSee('Leads do mês por origem');
        $this->get(route('admin.marketing.create'))->assertOk()->assertSee('Adicionar ao calendário');
        $this->get(route('admin.reviews.index'))->assertOk()->assertSee('Nota média');
        $this->get(route('admin.reviews.create'))->assertOk()->assertSee('autorizou publicar');
        $this->get(route('admin.chatbot.edit'))->assertOk()->assertSee('O que a IA sabe sobre a consultoria');
        $this->get(route('admin.site.edit'))->assertOk()->assertSee('WhatsApp dos botões');
    }

    public function test_student_pages_render_for_both_profiles(): void
    {
        $student = Student::factory()->create();
        Plan::factory()->create();

        $this->actingAs(User::factory()->owner()->create())->get(route('admin.students.show', $student))->assertOk()->assertSee('Abrir período');
        $this->actingAs(User::factory()->create())->get(route('admin.students.show', $student))->assertOk()->assertDontSee('Abrir período')->assertDontSee('Em atraso');
        $this->actingAs(User::factory()->create())->get(route('admin.plans.index'))->assertForbidden();
    }

    public function test_assistant_does_not_see_the_administration_menu(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Administração')
            ->assertDontSee(route('admin.settings.edit'))
            ->assertDontSee(route('admin.automation.edit'))
            ->assertDontSee(route('admin.chatbot.edit'))
            ->assertDontSee(route('admin.site.edit'))
            ->assertDontSee('Fat. Caixa');
    }
}
