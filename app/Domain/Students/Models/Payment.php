<?php

namespace App\Domain\Students\Models;

use App\Domain\Core\Support\Money;
use App\Domain\Metrics\Support\MetricsCache;
use App\Domain\Students\Enums\PaymentMethod;
use App\Domain\Students\Enums\PaymentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Parcela de um período. Paga (paid_on preenchido) entra no Fat. Caixa daquele dia.
 * Cartão parcelado vira uma parcela só, paga no dia seguinte (a operadora antecipa).
 * A entrada do Pix parcelado é a parcela 0.
 */
#[Fillable(['membership_id', 'student_id', 'installment', 'installments', 'amount_cents', 'due_on', 'paid_on', 'method', 'received_by'])]
class Payment extends Model
{
    protected static function booted(): void
    {
        static::saved(fn () => MetricsCache::flush());
        static::deleted(fn () => MetricsCache::flush());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'installment' => 'integer',
            'installments' => 'integer',
            'amount_cents' => 'integer',
            'due_on' => 'immutable_date',
            'paid_on' => 'immutable_date',
            'method' => PaymentMethod::class,
        ];
    }

    /**
     * @return BelongsTo<Membership, $this>
     */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @param  Builder<Payment>  $query
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->whereNull('paid_on')->where('due_on', '<', CarbonImmutable::today());
    }

    public function status(): PaymentStatus
    {
        return match (true) {
            $this->paid_on !== null && $this->paid_on->gt(CarbonImmutable::today()) => PaymentStatus::Scheduled,
            $this->paid_on !== null => PaymentStatus::Paid,
            $this->due_on->lt(CarbonImmutable::today()) => PaymentStatus::Overdue,
            default => PaymentStatus::Pending,
        };
    }

    public function isDownPayment(): bool
    {
        return $this->installment === 0;
    }

    /**
     * "Entrada" ou "2/5".
     */
    public function label(): string
    {
        return $this->isDownPayment() ? 'Entrada' : "{$this->installment}/{$this->installments}";
    }

    /**
     * Parcela em aberto de período combinado no Pix: tem botão "Cobrar" (WhatsApp).
     */
    public function isChargeable(): bool
    {
        return $this->paid_on === null && $this->membership?->payment_method === PaymentMethod::Pix;
    }

    /**
     * Preenche a mensagem de cobrança. {nome} fica para o whatsappUrl() do aluno.
     */
    public function chargeMessage(string $template, string $pixKey): string
    {
        return strtr($template, [
            '{parcela}' => $this->label(),
            '{valor}' => Money::format($this->amount_cents),
            '{vencimento}' => $this->due_on->format('d/m/Y'),
            '{pix}' => $pixKey !== '' ? $pixKey : 'a mesma chave de antes',
        ]);
    }
}
