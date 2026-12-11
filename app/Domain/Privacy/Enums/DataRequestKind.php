<?php

namespace App\Domain\Privacy\Enums;

/**
 * O que o titular pediu (LGPD, art. 18).
 */
enum DataRequestKind: string
{
    case Delete = 'delete';
    case Access = 'access';
    case Correct = 'correct';

    public function label(): string
    {
        return match ($this) {
            self::Delete => 'Excluir meus dados',
            self::Access => 'Saber quais dados vocês têm',
            self::Correct => 'Corrigir meus dados',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Delete => 'Exclusão',
            self::Access => 'Acesso',
            self::Correct => 'Correção',
        };
    }
}
