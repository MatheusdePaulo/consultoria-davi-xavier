<?php

namespace App\Domain\Privacy\Enums;

/**
 * Aberto → Atendido (feito e respondido) ou Recusado (com o motivo, ex.: não foi possível confirmar quem pediu).
 */
enum DataRequestStatus: string
{
    case Open = 'open';
    case Done = 'done';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberto',
            self::Done => 'Atendido',
            self::Rejected => 'Recusado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-amber-500/15 text-amber-300',
            self::Done => 'bg-emerald-500/15 text-emerald-300',
            self::Rejected => 'bg-white/5 text-davi-silver',
        };
    }
}
