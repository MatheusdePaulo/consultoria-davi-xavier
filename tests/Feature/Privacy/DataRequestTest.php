<?php

namespace Tests\Feature\Privacy;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Models\Lead;
use App\Domain\Privacy\Enums\DataRequestKind;
use App\Domain\Privacy\Enums\DataRequestStatus;
use App\Domain\Privacy\Models\DataRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DataRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_asks_to_delete_their_data_and_gets_a_protocol_with_the_deadline(): void
    {
        Carbon::setTestNow('2026-12-09 10:00:00');

        $this->post(route('privacy.request.store'), [
            'kind' => 'delete',
            'name' => 'Marina Souza',
            'phone' => '(85) 98888-7777',
            'details' => 'Quero sair da lista.',
            'confirm' => '1',
        ])->assertRedirect(route('privacy.request'));

        $request = DataRequest::query()->sole();
        $this->assertSame(DataRequestKind::Delete, $request->kind);
        $this->assertSame(DataRequestStatus::Open, $request->status);
        $this->assertSame('+5585988887777', $request->phone);
        $this->assertSame('2026-12-24', $request->due_on->toDateString());
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::DataRequestReceived->value, 'user_id' => null]);

        $this->get(route('privacy.request'))->assertSee('Pedido recebido — nº 0000'.$request->id)->assertSee('24/12/2026');
    }

    public function test_request_needs_a_contact_confirmation_and_no_bot_field(): void
    {
        $this->post(route('privacy.request.store'), ['kind' => 'delete', 'name' => 'Ana', 'confirm' => '1'])
            ->assertSessionHasErrors(['phone', 'email']);
        $this->post(route('privacy.request.store'), ['kind' => 'access', 'name' => 'Ana', 'email' => 'ana@exemplo.com'])
            ->assertSessionHasErrors('confirm');
        $this->post(route('privacy.request.store'), ['kind' => 'access', 'name' => 'Ana', 'email' => 'ana@exemplo.com', 'confirm' => '1', 'website' => 'x'])
            ->assertSessionHasErrors('website');

        $this->assertSame(0, DataRequest::query()->count());
    }

    public function test_requests_are_limited_per_visitor(): void
    {
        $data = ['kind' => 'access', 'name' => 'Ana', 'email' => 'ana@exemplo.com', 'confirm' => '1'];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('privacy.request.store'), $data)->assertRedirect();
        }

        $this->post(route('privacy.request.store'), $data)->assertTooManyRequests();
    }

    public function test_owner_finds_the_matching_lead_and_records_the_answer(): void
    {
        $owner = User::factory()->owner()->create();
        $lead = Lead::factory()->create(['name' => 'Marina Souza', 'phone' => '+5585988887777']);
        Lead::factory()->create(['name' => 'Outra Pessoa', 'phone' => '+5585911112222']);
        $request = DataRequest::factory()->create(['name' => 'Marina', 'phone' => '+5585988887777']);

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertSee('Pedidos LGPD');
        $this->actingAs($owner)->get(route('admin.privacy.index'))->assertOk()->assertSee('Marina')->assertSee('Responder até');
        $this->actingAs($owner)->get(route('admin.privacy.show', $request))
            ->assertOk()
            ->assertSee(route('admin.leads.show', $lead))
            ->assertDontSee('Outra Pessoa');

        $this->actingAs($owner)->put(route('admin.privacy.update', $request), ['status' => 'done', 'resolution' => 'Lead excluído; avisei no WhatsApp.'])
            ->assertRedirect(route('admin.privacy.index'));

        $request->refresh();
        $this->assertSame(DataRequestStatus::Done, $request->status);
        $this->assertSame($owner->id, $request->resolved_by);
        $this->assertDatabaseHas('audit_logs', ['event' => AuditEvent::DataRequestResolved->value, 'user_id' => $owner->id]);
    }

    public function test_only_the_owner_handles_requests(): void
    {
        $request = DataRequest::factory()->create();
        $assistant = User::factory()->create();

        $this->actingAs($assistant)->get(route('admin.privacy.index'))->assertForbidden();
        $this->actingAs($assistant)->get(route('admin.privacy.show', $request))->assertForbidden();
        $this->actingAs($assistant)->put(route('admin.privacy.update', $request), ['status' => 'done', 'resolution' => 'x'])->assertForbidden();
        $this->actingAs($assistant)->get(route('admin.dashboard'))->assertDontSee('Pedidos LGPD');
    }

    public function test_legal_pages_are_public_and_linked_from_the_site(): void
    {
        app(Settings::class)->update(['company.email' => 'contato@exemplo.com', 'company.whatsapp' => '+5585999990000']);
        $this->get(route('privacy'))->assertSee('o e-mail <a href="mailto:contato@exemplo.com">contato@exemplo.com</a> ou o <a href="https://wa.me/5585999990000"', false);

        $this->get(route('privacy'))->assertOk()->assertSee('Política de privacidade')->assertSee('Davi Xavier')->assertSee('Gemini');
        $this->get(route('terms'))->assertOk()->assertSee('O chat é uma inteligência artificial');
        $this->get(route('privacy.request'))->assertOk()->assertSee('Enviar pedido');

        $this->get(route('landing'))
            ->assertSee('href="'.route('privacy').'"', false)
            ->assertSee('href="'.route('privacy.request').'"', false)
            ->assertSee('href="'.route('terms').'"', false);
        $this->get(route('chatbot'))->assertSee(route('privacy'), false);
    }
}
