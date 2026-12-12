<?php

namespace Tests\Feature\Site;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::preventStrayRequests();
    }

    public function test_free_question_is_answered_by_gemini_with_the_rules_and_the_key_on_the_server(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply('Sim! O acompanhamento é pelo aplicativo.'))]);

        $this->postJson(route('chatbot.message'), [
            'message' => 'Vocês têm app?',
            'history' => [['role' => 'user', 'text' => 'Oi'], ['role' => 'model', 'text' => 'Oi! Como posso ajudar?']],
        ])->assertOk()->assertExactJson(['reply' => 'Sim! O acompanhamento é pelo aplicativo.']);

        Http::assertSent(function (Request $request): bool {
            return str_contains($request->url(), 'models/gemini-test:generateContent')
                && $request->hasHeader('x-goog-api-key', 'test-key')
                && str_contains($request['systemInstruction']['parts'][0]['text'], 'Não informe preços')
                && count($request['contents']) === 3
                && $request['generationConfig']['thinkingConfig']['thinkingLevel'] === 'low'
                && $request['generationConfig']['maxOutputTokens'] === 1024
                && $request['contents'][2]['parts'][0]['text'] === 'Vocês têm app?';
        });
    }

    public function test_without_ai_the_chat_falls_back_to_the_fixed_script(): void
    {
        Http::fake();

        config(['services.gemini.key' => null]);
        $this->postJson(route('chatbot.message'), ['message' => 'Tem app?'])->assertOk()->assertExactJson(['reply' => null]);

        config(['services.gemini.key' => 'test-key']);
        app(Settings::class)->update(['chatbot.enabled' => false]);
        $this->postJson(route('chatbot.message'), ['message' => 'Tem app?'])->assertOk()->assertExactJson(['reply' => null]);

        Http::assertNothingSent();
    }

    public function test_api_errors_and_answers_with_forbidden_words_are_discarded(): void
    {
        Http::fakeSequence('generativelanguage.googleapis.com/*')
            ->push(['error' => 'quota'], 429)
            ->push($this->geminiReply('Com o Davi o resultado é garantido!'));

        $this->postJson(route('chatbot.message'), ['message' => 'Funciona?'])->assertOk()->assertExactJson(['reply' => null]);
        $this->postJson(route('chatbot.message'), ['message' => 'Funciona?'])->assertOk()->assertExactJson(['reply' => null]);
    }

    public function test_chat_messages_are_limited_per_visitor(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply('Oi!'))]);

        for ($i = 0; $i < 12; $i++) {
            $this->postJson(route('chatbot.message'), ['message' => 'Oi'])->assertOk();
        }

        $this->postJson(route('chatbot.message'), ['message' => 'Oi'])->assertTooManyRequests();
        $this->postJson(route('chatbot.message'), ['message' => str_repeat('a', 301)])->assertStatus(429);
    }

    public function test_finished_triage_creates_a_chatbot_lead_with_consent(): void
    {
        $this->postJson(route('chatbot.lead'), [
            'consent' => true,
            'name' => 'Marina',
            'phone' => '(85) 98888-7777',
            'goal' => 'Ganhar massa muscular',
            'format' => 'Online',
            'routine' => '1 a 2 vezes por semana',
        ])->assertOk();

        $lead = Lead::query()->firstOrFail();
        $this->assertSame(LeadSource::Chatbot, $lead->source);
        $this->assertSame('+5585988887777', $lead->phone);
        $this->assertNotNull($lead->consented_at);
        $this->assertSame('chat-v1', $lead->consent_version);
        $this->assertStringContainsString('Objetivo: Ganhar massa muscular.', $lead->notes);

        // Mesmo telefone de novo: não duplica, anota no lead existente.
        $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Marina S.', 'phone' => '85988887777'])->assertOk();
        $this->assertSame(1, Lead::query()->count());
        $this->assertTrue($lead->events()->where('type', LeadEventType::Note)->where('body', 'like', 'Voltou pelo chat%')->exists());
    }

    public function test_lead_is_created_right_after_the_whatsapp_and_receives_the_answers_at_the_end(): void
    {
        $answersUrl = $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Marina', 'phone' => '(85) 98888-7777'])
            ->assertOk()
            ->json('answers_url');

        $lead = Lead::query()->firstOrFail();
        $this->assertSame(LeadSource::Chatbot, $lead->source);
        $this->assertSame('Deixou o WhatsApp no chat do site, mas não concluiu a triagem.', $lead->notes);

        $this->postJson($answersUrl, ['goal' => 'Emagrecer', 'format' => 'Online', 'routine' => 'Não treino ainda'])->assertOk();

        $this->assertSame('Objetivo: Emagrecer. Atendimento: Online. Rotina: Não treino ainda.', $lead->fresh()->notes);
    }

    public function test_answers_of_a_lead_already_in_the_funnel_become_a_note(): void
    {
        $lead = Lead::factory()->create(['phone' => '+5585988887777', 'notes' => 'Anotação do Davi']);

        $answersUrl = $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Marina', 'phone' => '85988887777'])->json('answers_url');
        $this->postJson($answersUrl, ['goal' => 'Emagrecer'])->assertOk();

        $this->assertSame('Anotação do Davi', $lead->fresh()->notes);
        $this->assertTrue($lead->events()->where('type', LeadEventType::Note)->where('body', 'Respostas da triagem no chat do site. Objetivo: Emagrecer.')->exists());
    }

    public function test_answers_need_the_signed_link_returned_with_the_lead(): void
    {
        $answersUrl = $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Marina', 'phone' => '85988887777'])->json('answers_url');
        $lead = Lead::query()->firstOrFail();

        $this->postJson(route('chatbot.lead.answers', ['lead' => $lead, 'novo' => 1]), ['goal' => 'Emagrecer'])->assertForbidden();
        $this->postJson(str_replace('novo=1', 'novo=0', $answersUrl), ['goal' => 'Emagrecer'])->assertForbidden();

        $this->assertSame('Deixou o WhatsApp no chat do site, mas não concluiu a triagem.', $lead->fresh()->notes);
    }

    public function test_lead_requires_consent_a_valid_phone_and_no_bot_field(): void
    {
        $this->postJson(route('chatbot.lead'), ['name' => 'Ana', 'phone' => '85988887777'])->assertJsonValidationErrors('consent');
        $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Ana', 'phone' => '123'])->assertJsonValidationErrors('phone');
        $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Ana', 'phone' => '85988887777', 'website' => 'x'])->assertJsonValidationErrors('website');

        $this->assertSame(0, Lead::query()->count());
    }

    public function test_chat_page_uses_the_whatsapp_from_settings_and_never_exposes_the_key(): void
    {
        app(Settings::class)->update(['company.whatsapp' => '+55 85 99999-0000']);

        $this->get(route('chatbot'))
            ->assertOk()
            ->assertSee('https://wa.me/5585999990000', false)
            ->assertSee('var AI_ON = true', false)
            ->assertDontSee('test-key');
    }

    public function test_chat_opened_from_the_site_shows_a_close_button_back_to_the_site(): void
    {
        $this->get(route('chatbot', ['de' => 'site']))
            ->assertOk()
            ->assertSee('aria-label="Fechar o chat e voltar para o site"', false)
            ->assertDontSee('aria-label="Voltar para o início"', false);

        $this->get(route('chatbot'))
            ->assertOk()
            ->assertSee('aria-label="Voltar para o início"', false)
            ->assertDontSee('aria-label="Fechar o chat e voltar para o site"', false);

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee(route('chatbot', ['de' => 'site']), false);
    }

    public function test_owner_configures_and_tests_the_bot_in_the_panel(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->geminiReply('Teste ok.'))]);
        $owner = User::factory()->owner()->create();

        $this->actingAs($owner)->get(route('admin.chatbot.edit'))->assertOk()->assertSee('Configurada')->assertSee('gemini-test');
        $this->actingAs($owner)->put(route('admin.chatbot.update'), ['enabled' => '1', 'knowledge' => '- Atende online.'])->assertSessionHasNoErrors();
        $this->assertSame('- Atende online.', app(Settings::class)->get('chatbot.knowledge'));

        $this->actingAs($owner)->post(route('admin.chatbot.test'), ['question' => 'Atende online?'])->assertSessionHas('testReply', 'Teste ok.');
        $this->actingAs(User::factory()->create())->get(route('admin.chatbot.edit'))->assertForbidden();
    }

    /**
     * @return array<string, mixed>
     */
    private function geminiReply(string $text): array
    {
        return ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $text]]]]]];
    }
}
