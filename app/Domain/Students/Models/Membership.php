<?php

namespace App\Domain\Students\Models;

use App\Domain\Leads\Models\Sale;
use App\Domain\Students\Enums\MembershipKind;
use App\Domain\Students\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Período de acompanhamento. Criado só pela action StartMembership (que gera as parcelas).
 * Aberto pela venda do lead: sale_id aponta a venda. payment_method diz se foi no Pix ou no cartão
 * (vazio nos períodos antigos); card_installments, em quantas vezes passou no cartão.
 */
#[Fillable(['student_id', 'plan_id', 'plan_name', 'kind', 'starts_on', 'ends_on', 'price_cents', 'created_by', 'sale_id', 'payment_method', 'card_installments'])]
class Membership extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => MembershipKind::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'price_cents' => 'integer',
            'payment_method' => PaymentMethod::class,
            'card_installments' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return BelongsTo<Sale, $this>
     */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->chaperone()->orderBy('installment');
    }

    /**
     * Como foi pago, para mostrar: "à vista no Pix", "12x no cartão", "entrada + 5x no Pix". Nulo nos períodos antigos.
     */
    public function paymentSummary(): ?string
    {
        if ($this->payment_method === null) {
            return null;
        }

        $installments = $this->payments->reject(fn (Payment $payment): bool => $payment->isDownPayment());
        $times = $this->card_installments ?? $installments->count();
        $method = $this->payment_method === PaymentMethod::CreditCard ? 'cartão' : $this->payment_method->label();
        $hasDownPayment = $installments->count() < $this->payments->count();

        return ($hasDownPayment ? 'entrada + ' : '').($times > 1 || $hasDownPayment ? "{$times}x" : 'à vista')." no {$method}";
    }

    /**
     * Dias até o fim do período (negativo = já terminou).
     */
    public function daysLeft(): int
    {
        return (int) CarbonImmutable::today()->diffInDays($this->ends_on, false);
    }

    public function isEnded(): bool
    {
        return $this->ends_on->lt(CarbonImmutable::today());
    }
}
