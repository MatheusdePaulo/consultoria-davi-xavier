<?php

namespace App\Domain\Results\Enums;

/**
 * Rascunho → Aprovado (pronto para o site) → Arquivado.
 * Só fica "Aprovado" com autorização assinada.
 */
enum ResultStatus: string
{
    case Draft = 'draft';
    case Approved = 'approved';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',
            self::Approved => 'Aprovado',
            self::Archived => 'Arquivado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Draft => 'bg-white/5 text-davi-silver',
            self::Approved => 'bg-emerald-500/15 text-emerald-300',
            self::Archived => 'bg-white/5 text-davi-silver line-through',
        };
    }
}
