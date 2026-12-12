<?php

namespace App\Domain\Students\Enums;

/**
 * Situação da parcela. Não é gravada: vem de paid_on e due_on.
 * "A receber": parcela de cartão, que a operadora paga sozinha na data (paid_on no futuro).
 */
enum PaymentStatus: string
{
    case Paid = 'paid';
    case Scheduled = 'scheduled';
    case Pending = 'pending';
    case Overdue = 'overdue';

    public function label(): string
    {
        return match ($this) {
            self::Paid => 'Pago',
            self::Scheduled => 'A receber',
            self::Pending => 'A vencer',
            self::Overdue => 'Em atraso',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Paid => 'bg-emerald-500/15 text-emerald-300',
            self::Scheduled => 'bg-sky-500/15 text-sky-300',
            self::Pending => 'bg-white/5 text-davi-silver',
            self::Overdue => 'bg-amber-500/15 text-amber-300',
        };
    }
}
