<?php

namespace Tests\Feature\Leads;

use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Enums\SaleType;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\Sale;
use App\Domain\Students\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_lead_normalizes_the_phone_and_records_the_initial_stage(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.leads.store'), [
            'name' => 'Maria Souza',
            'phone' => '(85) 99999-0000',
            'source' => LeadSource::Instagram->value,
            'stage' => LeadStage::Welcomed->value,
        ]);

        $lead = Lead::query()->firstOrFail();
        $response->assertRedirect(route('admin.leads.show', $lead));
        $this->assertSame('+5585999990000', $lead->phone);
        $this->assertSame(LeadStage::Welcomed, $lead->stage);
        $this->assertSame(2, $lead->events()->count());   // criado + boas-vindas
        $this->assertDatabaseHas('audit_logs', ['event' => 'lead.created', 'subject_id' => $lead->id]);
    }

    public function test_stage_change_can_be_backdated_and_undone(): void
    {
        $user = User::factory()->create();
        $lead = Lead::factory()->stage(LeadStage::Responded)->create();

        $this->actingAs($user)->post(route('admin.leads.stage.store', $lead), [
            'stage' => LeadStage::Scheduled->value,
            'occurred_on' => now()->subDays(2)->toDateString(),
            'note' => 'Call na quinta',
        ])->assertSessionHasNoErrors();

        $event = $lead->events()->latest('id')->firstOrFail();
        $this->assertSame(now()->subDays(2)->toDateString(), $event->occurred_at->toDateString());
        $this->assertSame('Call na quinta', $event->body);
        $this->assertSame(LeadStage::Scheduled, $lead->fresh()->stage);

        $this->actingAs($user)->delete(route('admin.leads.stage.destroy', $lead))->assertSessionHasNoErrors();

        $this->assertSame(LeadStage::Responded, $lead->fresh()->stage);
        $this->assertSame(0, $lead->events()->where('to_stage', LeadStage::Scheduled)->count());
    }

    public function test_scheduling_accepts_a_future_call_day_and_sets_it_as_the_next_follow_up(): void
    {
        $lead = Lead::factory()->stage(LeadStage::Responded)->create();
        $callDay = now()->addDays(7)->toDateString();

        $this->actingAs(User::factory()->create())->post(route('admin.leads.stage.store', $lead), [
            'stage' => LeadStage::Scheduled->value,
            'occurred_on' => now()->toDateString(),
            'call_on' => $callDay,
        ])->assertSessionHasNoErrors();

        $lead->refresh();
        $this->assertSame(LeadStage::Scheduled, $lead->stage);
        $this->assertSame($callDay, $lead->next_followup_at->toDateString());
        $this->assertTrue($lead->events()->latest('id')->firstOrFail()->occurred_at->isToday());
    }

    public function test_call_day_cannot_be_in_the_past(): void
    {
        $lead = Lead::factory()->stage(LeadStage::Responded)->create();

        $this->actingAs(User::factory()->create())->post(route('admin.leads.stage.store', $lead), [
            'stage' => LeadStage::Scheduled->value,
            'call_on' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors('call_on');
    }

    public function test_stage_cannot_jump_to_won_without_registering_a_sale(): void
    {
        $lead = Lead::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.leads.stage.store', $lead), ['stage' => LeadStage::Won->value])
            ->assertSessionHasErrors('stage');
    }

    public function test_owner_registers_a_follow_up_sale_automatically(): void
    {
        $owner = User::factory()->owner()->create();
        $lead = Lead::factory()->stage(LeadStage::Attended)->create();

        $this->actingAs($owner)->post(route('admin.leads.stage.store', $lead), ['stage' => LeadStage::FollowUp->value]);
        $this->actingAs($owner)->post(route('admin.leads.sales.store', $lead), [
            'plan_id' => Plan::factory()->create()->id,
            'amount' => '3.200,00',
            'sold_on' => now()->toDateString(),
            'payment_terms' => 'upfront',
            'method' => 'pix',
        ])->assertRedirect(route('admin.leads.show', $lead));

        $sale = Sale::query()->firstOrFail();
        $this->assertSame(SaleType::FollowUp, $sale->type);
        $this->assertSame(320000, $sale->amount_cents);
        $this->assertSame(LeadStage::Won, $lead->fresh()->stage);
    }

    public function test_assistant_cannot_register_sales_or_delete_leads(): void
    {
        $assistant = User::factory()->create();
        $lead = Lead::factory()->create();

        $this->actingAs($assistant)->post(route('admin.leads.sales.store', $lead), ['amount' => '100', 'sold_on' => now()->toDateString()])->assertForbidden();
        $this->actingAs($assistant)->delete(route('admin.leads.destroy', $lead))->assertForbidden();
        $this->actingAs($assistant)->get(route('admin.leads.show', $lead))->assertOk()->assertDontSee('Registrar venda');
    }

    public function test_owner_deletes_a_lead_and_its_timeline(): void
    {
        $owner = User::factory()->owner()->create();
        $lead = Lead::factory()->create();
        $lead->events()->create(['type' => 'note', 'body' => 'teste', 'occurred_at' => now()]);

        $this->actingAs($owner)->delete(route('admin.leads.destroy', $lead))->assertRedirect(route('admin.leads.index'));

        $this->assertDatabaseCount('leads', 0);
        $this->assertDatabaseCount('lead_events', 0);
    }

    public function test_follow_up_due_filter_and_search(): void
    {
        $user = User::factory()->create();
        Lead::factory()->stage(LeadStage::FollowUp)->create(['name' => 'Atrasada', 'next_followup_at' => now()->subDay()]);
        Lead::factory()->stage(LeadStage::FollowUp)->create(['name' => 'Futura', 'next_followup_at' => now()->addWeek()]);
        Lead::factory()->stage(LeadStage::Lost)->create(['name' => 'Perdida', 'next_followup_at' => now()->subDay()]);
        Lead::factory()->create(['name' => 'Fulano Telefone', 'phone' => '+5585988887777']);

        $this->actingAs($user)->get(route('admin.leads.index', ['due' => 1]))
            ->assertOk()->assertSee('Atrasada')->assertDontSee('Futura')->assertDontSee('Perdida');

        $this->actingAs($user)->get(route('admin.leads.index', ['q' => '8888-7777']))
            ->assertOk()->assertSee('Fulano Telefone')->assertDontSee('Atrasada');
    }

    public function test_whatsapp_link_fills_the_template_with_the_first_name(): void
    {
        $lead = Lead::factory()->make(['name' => 'Ana Paula Lima', 'phone' => '+5585999990000']);

        $this->assertSame('https://wa.me/5585999990000?text=Oi%2C%20Ana%21', $lead->whatsappUrl('Oi, {nome}!'));
        $this->assertNull(Lead::factory()->make(['phone' => null])->whatsappUrl('Oi'));
    }
}
