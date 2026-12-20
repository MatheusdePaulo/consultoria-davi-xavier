<?php

namespace App\Domain\Students\Actions;

use App\Domain\Students\Models\Membership;
use App\Domain\Students\Models\Payment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Corrige o valor total de um período (ex.: o Davi deu desconto e cadastrou o valor cheio do plano).
 * Refaz a conta como se o período tivesse sido cadastrado já com o valor certo:
 *
 *  - Uma parcela só (à vista ou cartão parcelado): ela passa a ter o valor novo.
 *  - Parcelado no Pix: a entrada continua igual; o restante é dividido de novo pelas parcelas
 *    (o centavo que sobra vai para a 1ª).
 *
 * Datas e baixas não mudam: parcela paga continua paga, só com o valor certo. A venda do lead (Fat. Bruto)
 * acompanha o valor novo.
 */
class ChangeMembershipPrice
{
    public function handle(Membership $membership, int $priceCents): Membership
    {
        return DB::transaction(function () use ($membership, $priceCents): Membership {
            $payments = $membership->payments()->get();
            $downPaymentCents = (int) $payments->filter(fn (Payment $payment): bool => $payment->isDownPayment())->sum('amount_cents');
            $installments = $payments->reject(fn (Payment $payment): bool => $payment->isDownPayment())->values();

            if ($priceCents <= $downPaymentCents) {
                throw new InvalidArgumentException('O valor tem que ser maior que a entrada.');
            }

            $membership->update(['price_cents' => $priceCents]);
            $membership->sale?->update(['amount_cents' => $priceCents]);

            if ($installments->isNotEmpty()) {
                $financedCents = $priceCents - $downPaymentCents;
                $base = intdiv($financedCents, $installments->count());
                $remainder = $financedCents - $base * $installments->count();

                $installments->each(fn (Payment $payment, int $index) => $payment->update([
                    'amount_cents' => $base + ($index === 0 ? $remainder : 0),
                ]));
            }

            return $membership->load('payments');
        });
    }
}
