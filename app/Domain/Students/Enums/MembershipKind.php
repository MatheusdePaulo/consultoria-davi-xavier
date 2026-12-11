<?php

namespace App\Domain\Students\Enums;

enum MembershipKind: string
{
    case New = 'new';
    case Renewal = 'renewal';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Primeiro período',
            self::Renewal => 'Renovação',
        };
    }
}
