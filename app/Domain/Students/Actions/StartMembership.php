<?php

namespace App\Domain\Students\Actions;

use App\Domain\Students\Enums\MembershipKind;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Models\Membership;
use App\Domain\Students\Models\Plan;
use App\Domain\Students\Models\Student;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Abre um período de acompanhamento (primeiro ou renovação) e gera as parcelas mensais.
 * O centavo que sobra da divisão vai para a 1ª parcela, para a soma bater com o valor total.
 */
class StartMembership
{
    public function handle(
        Student $student,
        Plan $plan,
        CarbonImmutable $startsOn,
        int $priceCents,
        int $installments,
        CarbonImmutable $firstDueOn,
        ?User $actor = null,
        ?PaymentMethod $firstPaidWith = null,
    ): Membership {
        return DB::transaction(function () use ($student, $plan, $startsOn, $priceCents, $installments, $firstDueOn, $actor, $firstPaidWith): Membership {
            $membership = $student->memberships()->create([
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'kind' => $student->memberships()->exists() ? MembershipKind::Renewal : MembershipKind::New,
                'starts_on' => $startsOn,
                'ends_on' => $startsOn->addMonthsNoOverflow($plan->duration_months)->subDay(),
                'price_cents' => $priceCents,
                'created_by' => $actor?->getKey(),
            ]);

            $base = intdiv($priceCents, $installments);
            $remainder = $priceCents - $base * $installments;

            for ($number = 1; $number <= $installments; $number++) {
                $paidNow = $number === 1 && $firstPaidWith !== null;

                $membership->payments()->create([
                    'student_id' => $student->id,
                    'installment' => $number,
                    'installments' => $installments,
                    'amount_cents' => $base + ($number === 1 ? $remainder : 0),
                    'due_on' => $firstDueOn->addMonthsNoOverflow($number - 1),
                    'paid_on' => $paidNow ? CarbonImmutable::today() : null,
                    'method' => $paidNow ? $firstPaidWith : null,
                    'received_by' => $paidNow ? $actor?->getKey() : null,
                ]);
            }

            return $membership;
        });
    }
}
