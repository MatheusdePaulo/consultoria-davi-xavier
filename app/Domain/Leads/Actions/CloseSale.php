<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\PaymentTerms;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\Sale;
use App\Domain\Students\Actions\StartMembership;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Venda fechada no lead: registra a venda (Fat. Bruto), cadastra o lead como aluno (ou usa o aluno que já existe)
 * e abre o período com as parcelas (regras de cada forma de pagamento na StartMembership).
 * Assim cada parcela existe num lugar só e o Fat. Caixa não conta duas vezes.
 */
class CloseSale
{
    public function __construct(private RegisterSale $registerSale, private StartMembership $startMembership) {}

    public function handle(
        Lead $lead,
        Plan $plan,
        int $amountCents,
        CarbonImmutable $soldOn,
        PaymentTerms $terms,
        PaymentMethod $method,
        int $installments = 1,
        ?CarbonImmutable $firstDueOn = null,
        bool $firstInstallmentPaid = false,
        ?User $actor = null,
        ?string $notes = null,
        int $downPaymentCents = 0,
    ): Sale {
        return DB::transaction(function () use ($lead, $plan, $amountCents, $soldOn, $terms, $method, $installments, $firstDueOn, $firstInstallmentPaid, $actor, $notes, $downPaymentCents): Sale {
            $sale = $this->registerSale->handle($lead, $amountCents, $soldOn, $actor, $notes);
            $student = $lead->student()->first() ?? $this->createStudent($lead);

            $membership = $this->startMembership->handle(
                $student, $plan, $soldOn, $amountCents, $terms, $method,
                $terms === PaymentTerms::Upfront ? 1 : $installments, $firstDueOn, $firstInstallmentPaid, $actor, $downPaymentCents,
            );
            $membership->update(['sale_id' => $sale->id]);

            return $sale->load('membership.payments', 'membership.student');
        });
    }

    private function createStudent(Lead $lead): Student
    {
        $student = new Student($lead->only(['name', 'phone', 'email', 'instagram']) + ['lead_id' => $lead->id]);
        $student->status = StudentStatus::Active;
        $student->save();

        return $student;
    }
}
