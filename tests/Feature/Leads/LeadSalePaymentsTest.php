<?php

namespace Tests\Feature\Leads;

use App\Domain\Core\Services\Settings;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Enums\PaymentStatus;
use App\Domain\Students\Models\Payment;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class LeadSalePaymentsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Lead $lead;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-03-10 10:00:00');
        $this->owner = User::factory()->owner()->create();
        $this->lead = Lead::factory()->stage(LeadStage::Attended)->create(['name' => 'Maria Souza', 'phone' => '+5585999990000']);
        $this->plan = Plan::factory()->create(['duration_months' => 12]);
    }

    /**
     * @param  array<string, mixed>  $payment
     */
    private function sell(array $payment): void
    {
        $this->actingAs($this->owner)->post(route('admin.leads.sales.store', $this->lead), [
            'plan_id' => $this->plan->id,
            'amount' => '1.200,00',
            'sold_on' => '2026-03-10',
        ] + $payment)->assertSessionHasNoErrors()->assertRedirect(route('admin.leads.show', $this->lead));
    }

    public function test_upfront_sale_turns_the_lead_into_a_student_with_one_paid_installment(): void
    {
        $this->sell(['payment_terms' => 'upfront', 'method' => 'credit_card']);

        $student = Student::query()->firstOrFail();
        $this->assertSame($this->lead->id, $student->lead_id);
        $this->assertSame('+5585999990000', $student->phone);

        $payment = Payment::query()->sole();
        $this->assertSame(120000, $payment->amount_cents);
        $this->assertSame('2026-03-10', $payment->paid_on->toDateString());
        $this->assertSame(PaymentMethod::CreditCard, $payment->method);
        $this->assertSame(120000, app(MetricsCalculator::class)->month(now())->total(Metric::CashRevenue));
        $this->assertSame(LeadStage::Won, $this->lead->fresh()->stage);
    }

    public function test_installments_on_pix_have_due_dates_and_a_charge_button(): void
    {
        app(Settings::class)->update(['company.pix_key' => 'davi@pix.com']);

        $this->sell(['payment_terms' => 'installments', 'method' => 'pix', 'installments' => 3, 'first_due_on' => '2026-03-15', 'first_paid' => '1']);

        $payments = Payment::query()->orderBy('installment')->get();
        $this->assertSame(['2026-03-15', '2026-04-15', '2026-05-15'], $payments->map(fn (Payment $payment): string => $payment->due_on->toDateString())->all());
        $this->assertSame('2026-03-10', $payments[0]->paid_on->toDateString());   // 1ª paga na venda
        $this->assertNull($payments[1]->paid_on);
        $this->assertFalse($payments[0]->isChargeable());
        $this->assertTrue($payments[1]->isChargeable());
        $this->assertSame(40000, app(MetricsCalculator::class)->month(now())->total(Metric::CashRevenue));

        $message = rawurlencode('Oi, Maria! Passando para lembrar da parcela 2/3 do acompanhamento: R$ 400,00, com vencimento em 15/04/2026. Chave Pix: davi@pix.com.');
        $this->actingAs($this->owner)->get(route('admin.leads.show', $this->lead))->assertOk()->assertSee('Cobrar')->assertSee($message, false);
        $this->actingAs($this->owner)->get(route('admin.students.show', Student::query()->firstOrFail()))->assertOk()->assertSee($message, false);
    }

    public function test_installments_on_card_enter_cash_in_full_the_day_after_the_sale(): void
    {
        $this->sell(['payment_terms' => 'installments', 'method' => 'credit_card', 'installments' => 12]);

        $payment = Payment::query()->sole();
        $this->assertSame(120000, $payment->amount_cents);
        $this->assertSame('2026-03-11', $payment->paid_on->toDateString());
        $this->assertSame(PaymentStatus::Scheduled, $payment->status());
        $this->assertFalse($payment->isChargeable());
        $this->assertSame(12, Student::query()->firstOrFail()->memberships()->firstOrFail()->card_installments);
        $this->assertSame(0, app(MetricsCalculator::class)->month(now())->total(Metric::CashRevenue));

        $this->actingAs($this->owner)->get(route('admin.leads.show', $this->lead))->assertOk()->assertSee('12x no cartão')->assertDontSee('>Cobrar<', false);

        Carbon::setTestNow('2026-03-11 10:00:00');
        $this->assertSame(PaymentStatus::Paid, $payment->status());
        $this->assertSame(120000, app(MetricsCalculator::class)->month(now())->total(Metric::CashRevenue));
        $this->assertSame(0, app(MetricsCalculator::class)->month(now()->addMonth())->total(Metric::CashRevenue));
    }

    public function test_pix_installments_sale_with_down_payment(): void
    {
        $this->sell(['payment_terms' => 'installments', 'method' => 'pix', 'down_payment' => '300,00', 'installments' => 3, 'first_due_on' => '2026-04-10']);

        $payments = Payment::query()->orderBy('installment')->get();
        $this->assertSame([30000, 30000, 30000, 30000], $payments->pluck('amount_cents')->all());
        $this->assertSame('2026-03-10', $payments[0]->paid_on->toDateString());
        $this->assertSame(30000, app(MetricsCalculator::class)->month(now())->total(Metric::CashRevenue));
        $this->actingAs($this->owner)->get(route('admin.leads.show', $this->lead))->assertOk()->assertSee('entrada + 3x no Pix')->assertSee('Entrada');
    }

    public function test_installment_sale_requires_the_number_of_installments_and_the_pix_due_date(): void
    {
        $this->actingAs($this->owner)->get(route('admin.leads.show', $this->lead))
            ->assertOk()->assertSee('Registrar venda')->assertSee('À vista')->assertSee('A prazo')->assertSee('Cartão')->assertSee('1º vencimento');

        $this->actingAs($this->owner)->post(route('admin.leads.sales.store', $this->lead), [
            'plan_id' => $this->plan->id, 'amount' => '1.200,00', 'sold_on' => '2026-03-10', 'payment_terms' => 'installments', 'method' => 'pix',
        ])->assertSessionHasErrors(['installments', 'first_due_on']);

        $this->assertSame(0, Student::query()->count());
        $this->assertSame(LeadStage::Attended, $this->lead->fresh()->stage);
    }

    public function test_lead_that_is_already_a_student_gets_a_new_period_instead_of_a_second_student(): void
    {
        $student = Student::factory()->create(['lead_id' => $this->lead->id]);

        $this->sell(['payment_terms' => 'upfront', 'method' => 'pix']);

        $this->assertSame(1, Student::query()->count());
        $this->assertSame(1, $student->memberships()->count());
    }
}
