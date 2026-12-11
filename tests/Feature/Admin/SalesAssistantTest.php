<?php

namespace Tests\Feature\Admin;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Students\Enums\MembershipKind;
use App\Domain\Students\Models\Membership;
use App\Domain\Students\Models\Payment;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SalesAssistantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::preventStrayRequests();
    }

    public function test_everyone_in_the_panel_uses_the_assistant_but_only_the_owner_edits_the_prompts(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.assistant.show'))
            ->assertOk()
            ->assertSee('Cobrar aluno atrasado')
            ->assertDontSee('Ajustar os prompts da IA');

        $this->actingAs(User::factory()->owner()->create())->get(route('admin.assistant.show'))
            ->assertOk()
            ->assertSee('Ajustar os prompts da IA');
    }

    public function test_lead_suggestions_use_the_situation_prompt_and_never_send_the_phone(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply(
            "1. Oi, Ana! Entendo, faz sentido pensar com calma.\n---\nOpção 2: Ana, o que mais pesa na sua decisão hoje?\n---\nAna, resultado garantido se fechar hoje!"
        ))]);
        $lead = Lead::factory()->stage(LeadStage::Proposal)->create(['name' => 'Ana Lima', 'phone' => '+5585999990000', 'objection' => 'Preço']);

        $this->actingAs(User::factory()->create())->post(route('admin.assistant.suggest'), [
            'mode' => 'objection', 'lead_id' => $lead->id, 'conversation' => 'Achei caro, vou pensar.', 'note' => 'posso parcelar em 3x',
        ])->assertRedirect()->assertSessionHas('suggestions', function (array $suggestions): bool {
            return count($suggestions) === 3
                && $suggestions[0]['text'] === 'Oi, Ana! Entendo, faz sentido pensar com calma.'      // numeração tirada
                && $suggestions[1]['text'] === 'Ana, o que mais pesa na sua decisão hoje?'
                && $suggestions[2]['alerts'] === ['garantido']                                         // marcada, não escondida
                && str_starts_with($suggestions[0]['whatsapp'], 'https://wa.me/5585999990000?text=');
        });

        Http::assertSent(function (Request $request): bool {
            $system = $request['systemInstruction']['parts'][0]['text'];
            $user = $request['contents'][0]['parts'][0]['text'];

            return str_contains($system, 'Objetivo: responder uma OBJEÇÃO')
                && str_contains($system, 'Não prometa nem garanta resultado')
                && str_contains($user, '- Lead: Ana')
                && str_contains($user, '- Objeção anotada: Preço')
                && str_contains($user, 'Observação do Davi: posso parcelar em 3x')
                && str_contains($user, 'Achei caro, vou pensar.')
                && ! str_contains($user, 'Lima')
                && ! str_contains($user, '99999');
        });
    }

    public function test_late_payment_sends_the_overdue_installments_of_the_student(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply("Oi, Bruno!\n---\nBruno, tudo certo?\n---\nOi, Bruno, passando aqui."))]);
        $student = Student::factory()->create(['name' => 'Bruno Costa']);
        $membership = Membership::query()->create([
            'student_id' => $student->id, 'plan_name' => 'Anual', 'kind' => MembershipKind::New,
            'starts_on' => now()->subMonths(2)->toDateString(), 'ends_on' => now()->addMonths(10)->toDateString(), 'price_cents' => 120000,
        ]);
        Payment::query()->create([
            'membership_id' => $membership->id, 'student_id' => $student->id, 'installment' => 2, 'installments' => 12,
            'amount_cents' => 10000, 'due_on' => now()->subDays(10)->toDateString(),
        ]);
        $lead = Lead::factory()->create();

        $this->actingAs(User::factory()->create())->post(route('admin.assistant.suggest'), [
            'mode' => 'late_payment', 'student_id' => $student->id, 'lead_id' => $lead->id, 'conversation' => 'Esqueci, mal!',
        ])->assertSessionHas('suggestions');

        Http::assertSent(function (Request $request): bool {
            $user = $request['contents'][0]['parts'][0]['text'];

            return str_contains($request['systemInstruction']['parts'][0]['text'], 'Objetivo: COBRAR uma parcela atrasada')
                && str_contains($user, '- Aluno: Bruno')
                && str_contains($user, 'Plano atual: Anual')
                && str_contains($user, 'Parcelas atrasadas: 1, total de R$ 100,00')
                && ! str_contains($user, '- Lead:');                                                   // lead não vale em situação de aluno
        });
    }

    public function test_without_the_key_the_page_explains_instead_of_failing(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();

        $this->actingAs(User::factory()->create())->post(route('admin.assistant.suggest'), ['mode' => 'welcome', 'conversation' => 'Oi!'])
            ->assertSessionHas('assistantError', fn (string $error): bool => str_contains($error, 'sem chave do Gemini'));

        Http::assertNothingSent();
    }

    public function test_owner_edits_the_prompts_and_the_assistant_user_cannot(): void
    {
        $prompts = ['base' => 'Fale como o Davi.', 'close_lead' => 'Feche.', 'welcome' => 'Receba.', 'objection' => 'Contorne.',
            'late_payment' => 'Cobre.', 'renewal' => 'Renove.', 'review_request' => 'Peça depoimento.'];

        $this->actingAs(User::factory()->create())->put(route('admin.assistant.prompts.update'), ['prompts' => $prompts])->assertForbidden();

        $this->actingAs(User::factory()->owner()->create())->put(route('admin.assistant.prompts.update'), ['prompts' => $prompts])
            ->assertRedirect(route('admin.assistant.show'));

        $this->assertSame('Cobre.', app(Settings::class)->get('assistant.late_payment'));
        $this->assertDatabaseHas('audit_logs', ['event' => 'settings.updated']);
    }

    public function test_long_prompts_up_to_ten_thousand_characters_are_accepted(): void
    {
        $owner = User::factory()->owner()->create();
        $prompts = ['base' => str_repeat('a', 10000), 'close_lead' => 'Feche.', 'welcome' => 'Receba.', 'objection' => 'Contorne.',
            'late_payment' => 'Cobre.', 'renewal' => 'Renove.', 'review_request' => 'Peça depoimento.'];

        $this->actingAs($owner)->put(route('admin.assistant.prompts.update'), ['prompts' => $prompts])->assertSessionHasNoErrors();
        $this->assertSame(10000, mb_strlen((string) app(Settings::class)->get('assistant.base')));

        $prompts['base'] = str_repeat('a', 10001);
        $this->actingAs($owner)->put(route('admin.assistant.prompts.update'), ['prompts' => $prompts])->assertSessionHasErrors('prompts.base');
    }

    /**
     * @return array<string, mixed>
     */
    private function geminiReply(string $text): array
    {
        return ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $text]]]]]];
    }
}
