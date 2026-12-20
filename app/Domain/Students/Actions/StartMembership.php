<?php

namespace App\Domain\Students\Actions;

use App\Domain\Leads\Enums\PaymentTerms;
use App\Domain\Students\Enums\MembershipKind;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Models\Membership;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Abre um período de acompanhamento (primeiro ou renovação) e gera as parcelas conforme o pagamento combinado:
 *
 *  - À vista: uma parcela, já paga no início.
 *  - A prazo no cartão: o Davi recebe o valor cheio no dia seguinte (a operadora antecipa). Vira uma parcela só,
 *    paga no dia seguinte ao início; em quantas vezes o aluno passou fica em card_installments, só como informação.
 *  - A prazo no Pix: parcelas mensais a partir do 1º vencimento; as em aberto têm botão "Cobrar".
 *    Pode ter entrada: vira a parcela 0 ("Entrada"), paga no início, e o restante é dividido nas parcelas.
 *    O centavo que sobra da divisão vai para a 1ª parcela, para a soma bater com o valor total.
 */
class StartMembership
{
    public function handle(
        Student $student,
        Plan $plan,
        CarbonImmutable $startsOn,
        int $priceCents,
        PaymentTerms $terms,
        PaymentMethod $method,
        int $installments = 1,
        ?CarbonImmutable $firstDueOn = null,
        bool $firstInstallmentPaid = false,
        ?User $actor = null,
        int $downPaymentCents = 0,
    ): Membership {
        return DB::transaction(function () use ($student, $plan, $startsOn, $priceCents, $terms, $method, $installments, $firstDueOn, $firstInstallmentPaid, $actor, $downPaymentCents): Membership {
            $isCardInstallments = $terms === PaymentTerms::Installments && $method === PaymentMethod::CreditCard;

            $membership = $student->memberships()->create([
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'kind' => $student->memberships()->exists() ? MembershipKind::Renewal : MembershipKind::New,
                'starts_on' => $startsOn,
                'ends_on' => $startsOn->addMonthsNoOverflow($plan->duration_months)->subDay(),
                'price_cents' => $priceCents,
                'payment_method' => $method,
                'card_installments' => $isCardInstallments ? $installments : null,
                'created_by' => $actor?->getKey(),
            ]);

            if ($terms === PaymentTerms::Upfront || $isCardInstallments) {
                $paidOn = $isCardInstallments ? $startsOn->addDay() : $startsOn;
                $this->createPayment($membership, 1, 1, $priceCents, $paidOn, $paidOn, $method, $actor);

                return $membership;
            }

            if ($downPaymentCents > 0) {
                $this->createPayment($membership, 0, $installments, $downPaymentCents, $startsOn, $startsOn, $method, $actor);
            }

            $firstDueOn ??= $startsOn;
            $financedCents = $priceCents - $downPaymentCents;
            $base = intdiv($financedCents, $installments);
            $remainder = $financedCents - $base * $installments;

            for ($number = 1; $number <= $installments; $number++) {
                $paidOn = $number === 1 && $firstInstallmentPaid ? $startsOn : null;
                $amountCents = $base + ($number === 1 ? $remainder : 0);

                $this->createPayment($membership, $number, $installments, $amountCents, $firstDueOn->addMonthsNoOverflow($number - 1), $paidOn, $method, $actor);
            }

            return $membership;
        });
    }

    private function createPayment(
        Membership $membership,
        int $number,
        int $installments,
        int $amountCents,
        CarbonImmutable $dueOn,
        ?CarbonImmutable $paidOn,
        PaymentMethod $method,
        ?User $actor,
    ): void {
        $membership->payments()->create([
            'student_id' => $membership->student_id,
            'installment' => $number,
            'installments' => $installments,
            'amount_cents' => $amountCents,
            'due_on' => $dueOn,
            'paid_on' => $paidOn,
            'method' => $paidOn !== null ? $method : null,
            'received_by' => $paidOn !== null ? $actor?->getKey() : null,
        ]);
    }
}
