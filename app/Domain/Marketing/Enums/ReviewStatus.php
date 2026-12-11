<?php

namespace App\Domain\Marketing\Enums;

/**
 * Pendente → Aprovada (pode ir para o site, se autorizada) ou Oculta.
 */
enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Approved => 'Aprovada',
            self::Hidden => 'Oculta',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-500/15 text-amber-300',
            self::Approved => 'bg-emerald-500/15 text-emerald-300',
            self::Hidden => 'bg-white/5 text-davi-silver',
        };
    }
}
