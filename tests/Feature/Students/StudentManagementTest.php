<?php

namespace Tests\Feature\Students;

use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Domain\Students\Enums\MembershipKind;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Payment;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_won_lead_becomes_a_student_with_its_contact_data(): void
    {
        $lead = Lead::factory()->stage(LeadStage::Won)->create(['name' => 'Maria Souza', 'phone' => '+5585999990000']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.leads.show', $lead))->assertSee('Cadastrar como aluno');
        $this->actingAs($user)->get(route('admin.students.create', ['lead' => $lead->id]))->assertOk()->assertSee('Maria Souza');

        $response = $this->actingAs($user)->post(route('admin.students.store'), [
            'lead_id' => $lead->id,
            'name' => 'Maria Souza',
            'phone' => '(85) 99999-0000',
        ]);

        $student = Student::query()->firstOrFail();
        $response->assertRedirect(route('admin.students.show', $student));
        $this->assertSame($lead->id, $student->lead_id);
        $this->assertSame('+5585999990000', $student->phone);
        $this->assertSame(StudentStatus::Active, $student->status);
        $this->assertDatabaseHas('audit_logs', ['event' => 'student.created', 'subject_id' => $student->id]);

        // O mesmo lead não vira aluno duas vezes.
        $this->actingAs($user)->post(route('admin.students.store'), ['lead_id' => $lead->id, 'name' => 'Maria'])->assertSessionHasErrors('lead_id');
    }

    public function test_opening_a_period_splits_the_price_into_monthly_installments(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 3]);

        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id,
            'starts_on' => '2026-01-31',
            'price' => '1.000,00',
            'payment_terms' => 'installments',
            'method' => PaymentMethod::Pix->value,
            'installments' => 3,
            'first_due_on' => '2026-01-31',
            'first_paid' => '1',
        ])->assertSessionHasNoErrors();

        $membership = $student->memberships()->firstOrFail();
        $this->assertSame(MembershipKind::New, $membership->kind);
        $this->assertSame('2026-04-29', $membership->ends_on->toDateString());   // 31/01 + 3 meses − 1 dia, sem "estourar" fevereiro
        $this->assertSame(100000, $membership->price_cents);

        $payments = $membership->payments;
        $this->assertSame([33334, 33333, 33333], $payments->pluck('amount_cents')->all());   // o centavo que sobra vai na 1ª
        $this->assertSame(['2026-01-31', '2026-02-28', '2026-03-31'], $payments->map(fn (Payment $payment) => $payment->due_on->toDateString())->all());
        $this->assertSame('2026-01-31', $payments[0]->paid_on->toDateString());   // paga no início, não no dia do cadastro
        $this->assertSame(PaymentMethod::Pix, $payments[0]->method);
        $this->assertNull($payments[1]->paid_on);

        // Renovar começa no dia seguinte ao fim do período atual.
        $this->actingAs($owner)->get(route('admin.students.show', $student))->assertOk()->assertSee('value="2026-04-30"', false);
        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => '2026-04-30', 'price' => '900', 'payment_terms' => 'upfront', 'method' => 'pix',
        ])->assertSessionHasNoErrors();
        $this->assertSame(MembershipKind::Renewal, $student->currentMembership()->firstOrFail()->kind);
    }

    public function test_upfront_period_is_one_installment_paid_on_the_start_day(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 12]);

        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => '2026-09-10', 'price' => '3.600,00', 'payment_terms' => 'upfront', 'method' => 'pix',
        ])->assertSessionHasNoErrors();

        $payment = Payment::query()->sole();
        $this->assertSame(360000, $payment->amount_cents);
        $this->assertSame('2026-09-10', $payment->paid_on->toDateString());
        $this->assertSame(PaymentMethod::Pix, $payment->method);
    }

    public function test_card_installments_enter_cash_in_full_the_day_after_the_start(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 12]);

        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => '2026-09-10', 'price' => '3.600,00', 'payment_terms' => 'installments', 'method' => 'credit_card', 'installments' => 12,
        ])->assertSessionHasNoErrors();

        $membership = $student->memberships()->firstOrFail();
        $this->assertSame(12, $membership->card_installments);
        $this->assertSame('12x no cartão', $membership->paymentSummary());

        $payment = Payment::query()->sole();
        $this->assertSame(360000, $payment->amount_cents);
        $this->assertSame('2026-09-11', $payment->paid_on->toDateString());
        $this->assertFalse($payment->isChargeable());

        $calculator = app(MetricsCalculator::class);
        $this->assertSame(360000, $calculator->month(CarbonImmutable::parse('2026-09-01'))->total(Metric::CashRevenue));
        $this->assertSame(0, $calculator->month(CarbonImmutable::parse('2026-10-01'))->total(Metric::CashRevenue));
    }

    public function test_pix_installments_with_down_payment_enter_the_down_payment_on_the_start_and_split_the_rest(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create(['phone' => '+5585999990000']);
        $plan = Plan::factory()->create(['duration_months' => 6]);

        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => '2026-09-10', 'price' => '2.000,00', 'payment_terms' => 'installments', 'method' => 'pix',
            'down_payment' => '800,00', 'installments' => 5, 'first_due_on' => '2026-10-10',
        ])->assertSessionHasNoErrors();

        $payments = Payment::query()->orderBy('installment')->get();
        $this->assertSame(['Entrada', '1/5', '2/5', '3/5', '4/5', '5/5'], $payments->map->label()->all());
        $this->assertSame([80000, 24000, 24000, 24000, 24000, 24000], $payments->pluck('amount_cents')->all());
        $this->assertSame('2026-09-10', $payments[0]->paid_on->toDateString());
        $this->assertSame(['2026-10-10', '2026-11-10', '2026-12-10', '2027-01-10', '2027-02-10'], $payments->slice(1)->map(fn (Payment $payment): string => $payment->due_on->toDateString())->values()->all());
        $this->assertNull($payments[1]->paid_on);
        $this->assertTrue($payments[1]->isChargeable());
        $this->assertSame('entrada + 5x no Pix', $student->memberships()->firstOrFail()->paymentSummary());
        $this->assertSame(80000, app(MetricsCalculator::class)->month(CarbonImmutable::parse('2026-09-01'))->total(Metric::CashRevenue));

        $this->actingAs($owner)->get(route('admin.students.show', $student))->assertOk()->assertSee('Entrada');

        // A parcela de outubro entra no Caixa de outubro quando é dada a baixa.
        $this->actingAs($owner)->post(route('admin.payments.receive', $payments[1]), ['paid_on' => '2026-10-10', 'method' => 'pix'])->assertSessionHasNoErrors();
        $this->assertSame(24000, app(MetricsCalculator::class)->month(CarbonImmutable::parse('2026-10-01'))->total(Metric::CashRevenue));
    }

    public function test_down_payment_must_be_smaller_than_the_total(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 6]);

        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => '2026-09-10', 'price' => '2.000,00', 'payment_terms' => 'installments', 'method' => 'pix',
            'down_payment' => '2.000,00', 'installments' => 5, 'first_due_on' => '2026-10-10',
        ])->assertSessionHasErrors('down_payment');
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_correcting_the_price_recalculates_the_installments_and_keeps_payments(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 12]);
        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => '2026-09-10', 'price' => '3.500,00', 'payment_terms' => 'installments', 'method' => 'pix',
            'installments' => 4, 'first_due_on' => '2026-09-10', 'first_paid' => '1',
        ])->assertSessionHasNoErrors();
        $membership = $student->memberships()->firstOrFail();

        $this->actingAs($owner)->patch(route('admin.students.memberships.price', [$student, $membership]), ['new_price' => '3.200,00'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.students.show', $student));

        $this->assertSame(320000, $membership->fresh()->price_cents);
        $payments = $membership->payments()->get();
        $this->assertSame([80000, 80000, 80000, 80000], $payments->pluck('amount_cents')->all());
        $this->assertSame('2026-09-10', $payments[0]->paid_on->toDateString());   // a baixa continua
        $this->assertNull($payments[1]->paid_on);
        $this->assertSame(80000, app(MetricsCalculator::class)->month(CarbonImmutable::parse('2026-09-01'))->total(Metric::CashRevenue));
        $this->assertDatabaseHas('audit_logs', ['event' => 'membership.price_changed', 'subject_id' => $membership->id]);
    }

    public function test_correcting_the_price_keeps_the_down_payment_and_follows_the_lead_sale(): void
    {
        $owner = User::factory()->owner()->create();
        $lead = Lead::factory()->stage(LeadStage::Attended)->create();
        $plan = Plan::factory()->create(['duration_months' => 6]);
        $this->actingAs($owner)->post(route('admin.leads.sales.store', $lead), [
            'plan_id' => $plan->id, 'amount' => '2.000,00', 'sold_on' => now()->toDateString(), 'payment_terms' => 'installments', 'method' => 'pix',
            'down_payment' => '800,00', 'installments' => 5, 'first_due_on' => now()->addMonth()->toDateString(),
        ])->assertSessionHasNoErrors();
        $student = Student::query()->firstOrFail();
        $membership = $student->memberships()->firstOrFail();

        $this->actingAs($owner)->patch(route('admin.students.memberships.price', [$student, $membership]), ['new_price' => '800,00'])
            ->assertSessionHasErrors('new_price');

        $this->actingAs($owner)->patch(route('admin.students.memberships.price', [$student, $membership]), ['new_price' => '1.800,00'])
            ->assertSessionHasNoErrors();

        $this->assertSame([80000, 20000, 20000, 20000, 20000, 20000], $membership->payments()->pluck('amount_cents')->all());
        $this->assertSame(180000, $membership->sale()->firstOrFail()->amount_cents);
        $this->assertSame(180000, app(MetricsCalculator::class)->month(now())->total(Metric::GrossRevenue));
    }

    public function test_only_finance_can_correct_the_price_and_only_of_the_students_own_period(): void
    {
        $owner = User::factory()->owner()->create();
        $assistant = User::factory()->create();
        $student = Student::factory()->create();
        $other = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 12]);
        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => now()->toDateString(), 'price' => '3.500,00', 'payment_terms' => 'upfront', 'method' => 'pix',
        ]);
        $membership = $student->memberships()->firstOrFail();

        $this->actingAs($assistant)->patch(route('admin.students.memberships.price', [$student, $membership]), ['new_price' => '3.200,00'])->assertForbidden();
        $this->actingAs($owner)->patch(route('admin.students.memberships.price', [$other, $membership]), ['new_price' => '3.200,00'])->assertNotFound();

        $this->actingAs($owner)->patch(route('admin.students.memberships.price', [$student, $membership]), ['new_price' => '3.200,00'])->assertSessionHasNoErrors();
        $this->assertSame(320000, Payment::query()->sole()->amount_cents);
    }

    public function test_paid_installments_enter_cash_revenue_on_the_payment_day(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 2]);
        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => now()->toDateString(), 'price' => '600,00', 'payment_terms' => 'installments', 'method' => 'pix', 'installments' => 2, 'first_due_on' => now()->toDateString(),
        ]);
        $payment = Payment::query()->where('installment', 1)->firstOrFail();
        $calculator = app(MetricsCalculator::class);

        $this->assertSame(0, $calculator->month(now())->total(Metric::CashRevenue));

        $this->actingAs($owner)->post(route('admin.payments.receive', $payment), [
            'paid_on' => now()->toDateString(),
            'method' => PaymentMethod::CreditCard->value,
        ])->assertSessionHasNoErrors();

        $this->assertSame(30000, $calculator->month(now())->total(Metric::CashRevenue));
        $this->assertDatabaseHas('audit_logs', ['event' => 'payment.received', 'subject_id' => $payment->id]);

        $this->actingAs($owner)->delete(route('admin.payments.revert', $payment))->assertSessionHasNoErrors();
        $this->assertSame(0, $calculator->month(now())->total(Metric::CashRevenue));
    }

    public function test_assistant_sees_the_student_but_not_values_or_payments(): void
    {
        $assistant = User::factory()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['price_cents' => 987600]);
        $student->memberships()->create([
            'plan_id' => $plan->id, 'plan_name' => $plan->name, 'kind' => MembershipKind::New,
            'starts_on' => now()->toDateString(), 'ends_on' => now()->addYear()->toDateString(), 'price_cents' => 987600,
        ])->payments()->create(['student_id' => $student->id, 'installment' => 1, 'installments' => 1, 'amount_cents' => 987600, 'due_on' => now()->toDateString()]);
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($assistant)->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee($plan->name)
            ->assertDontSee('9.876,00')
            ->assertDontSee('Dar baixa');

        $this->actingAs($assistant)->post(route('admin.payments.receive', $payment), ['paid_on' => now()->toDateString(), 'method' => 'pix'])->assertForbidden();
        $this->actingAs($assistant)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => now()->toDateString(), 'price' => '100', 'payment_terms' => 'upfront', 'method' => 'pix',
        ])->assertForbidden();
        $this->actingAs($assistant)->get(route('admin.students.index', ['view' => 'overdue']))->assertSessionHasErrors('view');
        $this->actingAs($assistant)->delete(route('admin.students.destroy', $student))->assertForbidden();
    }

    public function test_renewals_list_shows_active_students_whose_current_period_is_ending(): void
    {
        $owner = User::factory()->owner()->create();
        $ending = $this->studentWithPeriodEnding('Ana Termina', now()->addDays(10));
        $this->studentWithPeriodEnding('Bruno Longe', now()->addDays(90));
        $this->studentWithPeriodEnding('Carla Pausada', now()->addDays(5))->update(['status' => StudentStatus::Paused]);

        // Já renovou: o período atual é o novo, que termina longe.
        $renewed = $this->studentWithPeriodEnding('Diego Renovou', now()->addDays(3));
        $renewed->memberships()->create([
            'plan_name' => 'Plano', 'kind' => MembershipKind::Renewal, 'price_cents' => 1000,
            'starts_on' => now()->addDays(4)->toDateString(), 'ends_on' => now()->addYear()->toDateString(),
        ]);

        $this->actingAs($owner)->get(route('admin.students.index', ['view' => 'renewals']))
            ->assertOk()
            ->assertSee($ending->name)
            ->assertSee('Vence em 10d')
            ->assertDontSee('Bruno Longe')
            ->assertDontSee('Carla Pausada')
            ->assertDontSee('Diego Renovou');

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk()->assertSee('Ana Termina');
    }

    public function test_deleting_a_student_keeps_paid_installments_in_cash_and_drops_open_ones(): void
    {
        $owner = User::factory()->owner()->create();
        $student = Student::factory()->create();
        $plan = Plan::factory()->create(['duration_months' => 2]);
        $this->actingAs($owner)->post(route('admin.students.memberships.store', $student), [
            'plan_id' => $plan->id, 'starts_on' => now()->toDateString(), 'price' => '500', 'payment_terms' => 'installments', 'installments' => 2,
            'first_due_on' => now()->toDateString(), 'first_paid' => '1', 'method' => 'pix',
        ]);

        $this->actingAs($owner)->delete(route('admin.students.destroy', $student))->assertRedirect(route('admin.students.index'));

        $this->assertModelMissing($student);
        $this->assertSame(1, Payment::query()->count());
        $this->assertDatabaseHas('payments', ['student_id' => null, 'membership_id' => null, 'amount_cents' => 25000]);
        $this->assertSame(25000, app(MetricsCalculator::class)->month(now())->total(Metric::CashRevenue));
    }

    public function test_only_the_owner_manages_plans(): void
    {
        $payload = ['name' => 'Projeto 6 meses', 'duration_months' => 6, 'price' => '1.800,00', 'installments' => 6, 'is_active' => '1'];

        $this->actingAs(User::factory()->create())->post(route('admin.plans.store'), $payload)->assertForbidden();
        $this->actingAs(User::factory()->owner()->create())->post(route('admin.plans.store'), $payload)->assertRedirect(route('admin.plans.index'));

        $this->assertDatabaseHas('plans', ['name' => 'Projeto 6 meses', 'price_cents' => 180000, 'installments' => 6]);
    }

    private function studentWithPeriodEnding(string $name, DateTimeInterface $endsOn): Student
    {
        $student = Student::factory()->create(['name' => $name]);
        $student->memberships()->create([
            'plan_name' => 'Plano', 'kind' => MembershipKind::New, 'price_cents' => 1000,
            'starts_on' => CarbonImmutable::instance($endsOn)->subYear()->toDateString(), 'ends_on' => CarbonImmutable::instance($endsOn)->toDateString(),
        ]);

        return $student;
    }
}
