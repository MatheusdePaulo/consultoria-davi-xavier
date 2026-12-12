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
 * e abre o período com as parcelas. Assim cada parcela existe num lugar só e o Fat. Caixa não conta duas vezes.
 *
 *  - À vista: uma parcela, já paga na data da venda.
 *  - A prazo no cartão: a operadora paga sozinha, uma parcela por mês a partir de um mês depois da venda
 *    (já nascem com paid_on = vencimento, sem cobrança).
 *  - A prazo no Pix: parcelas mensais a partir do 1º vencimento; as em aberto têm botão "Cobrar".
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
    ): Sale {
        return DB::transaction(function () use ($lead, $plan, $amountCents, $soldOn, $terms, $method, $installments, $firstDueOn, $firstInstallmentPaid, $actor, $notes): Sale {
            $sale = $this->registerSale->handle($lead, $amountCents, $soldOn, $actor, $notes);
            $student = $lead->student()->first() ?? $this->createStudent($lead);

            $isUpfront = $terms === PaymentTerms::Upfront;
            $installments = $isUpfront ? 1 : $installments;
            $firstDueOn = match (true) {
                $isUpfront => $soldOn,
                $method === PaymentMethod::CreditCard => $soldOn->addMonthNoOverflow(),
                default => $firstDueOn ?? $soldOn,
            };

            $membership = $this->startMembership->handle($student, $plan, $soldOn, $amountCents, $installments, $firstDueOn, $actor);
            $membership->update(['sale_id' => $sale->id, 'payment_method' => $method]);

            foreach ($membership->payments as $payment) {
                $paidOn = match (true) {
                    $isUpfront => $soldOn,
                    $method === PaymentMethod::CreditCard => $payment->due_on,
                    $firstInstallmentPaid && $payment->installment === 1 => $soldOn,
                    default => null,
                };

                if ($paidOn !== null) {
                    $payment->update(['paid_on' => $paidOn, 'method' => $method, 'received_by' => $actor?->getKey()]);
                }
            }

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
