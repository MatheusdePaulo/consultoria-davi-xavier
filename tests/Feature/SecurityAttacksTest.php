<?php

namespace Tests\Feature;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Models\Lead;
use App\Domain\Results\Enums\ResultStatus;
use App\Domain\Results\Models\Result;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ataques comuns: JavaScript em campos de texto (XSS), excesso de requisições e SQL na busca.
 */
class SecurityAttacksTest extends TestCase
{
    use RefreshDatabase;

    private const XSS = '<script>alert("xss")</script>';

    private const XSS_IMG = '<img src=x onerror=alert(1)>';

    public function test_javascript_sent_by_a_visitor_in_the_chat_is_shown_as_text_in_the_panel(): void
    {
        $this->postJson(route('chatbot.lead'), [
            'consent' => true,
            'name' => 'Ana '.self::XSS,
            'phone' => '(85) 98888-7777',
            'goal' => self::XSS_IMG,
            'format' => 'Online',
            'routine' => self::XSS,
        ])->assertOk();

        $lead = Lead::query()->firstOrFail();
        $this->actingAs(User::factory()->owner()->create());

        foreach ([route('admin.leads.index'), route('admin.leads.show', $lead), route('admin.dashboard')] as $page) {
            $this->get($page)
                ->assertOk()
                ->assertDontSee(self::XSS, false)
                ->assertDontSee(self::XSS_IMG, false);
        }

        $this->get(route('admin.leads.show', $lead))->assertSee(e(self::XSS), false);
    }

    public function test_javascript_typed_in_the_panel_does_not_run_on_the_public_site(): void
    {
        app(Settings::class)->update([
            'company.name' => 'TEAM '.self::XSS,
            'company.owner_name' => 'Davi '.self::XSS_IMG,
        ]);
        Result::factory()->authorized()->create(['status' => ResultStatus::Approved, 'display_name' => self::XSS, 'period_label' => self::XSS_IMG]);

        foreach ([route('landing'), route('entrada'), route('privacy')] as $page) {
            $html = $this->get($page)->assertOk()->getContent();

            $this->assertStringNotContainsString(self::XSS, $html, $page);
            $this->assertStringNotContainsString(self::XSS_IMG, $html, $page);
            // O JSON-LD não pode ser fechado por um "</script>" vindo das Configurações.
            $this->assertStringNotContainsString('</script><script>', $html, $page);
        }
    }

    public function test_chat_lead_form_is_limited_per_visitor(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Ana', 'phone' => '8598888770'.$i])->assertOk();
        }

        $this->postJson(route('chatbot.lead'), ['consent' => true, 'name' => 'Ana', 'phone' => '85988887709'])->assertTooManyRequests();
    }

    public function test_sql_in_the_panel_search_is_treated_as_plain_text(): void
    {
        Lead::factory()->count(3)->create();
        $this->actingAs(User::factory()->owner()->create());

        foreach (["' OR 1=1 --", '"; DROP TABLE leads; --', '%_%'] as $term) {
            $this->get(route('admin.leads.index', ['q' => $term]))->assertOk();
            $this->get(route('admin.students.index', ['q' => $term]))->assertOk();
        }

        $this->assertSame(3, Lead::query()->count());
    }

    public function test_panel_and_private_photos_are_closed_to_visitors(): void
    {
        $draft = Result::factory()->authorized()->create(['status' => ResultStatus::Draft]);

        $this->get(route('admin.leads.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.results.file', [$draft, 'antes']))->assertRedirect(route('admin.login'));
        $this->get(route('site.results.photo', [$draft, 'antes']))->assertNotFound();
        // Disco privado: nem pelo caminho direto (403 sem link assinado, ou 404).
        $this->assertContains($this->get('/storage/'.$draft->before_path)->status(), [403, 404]);
    }
}
