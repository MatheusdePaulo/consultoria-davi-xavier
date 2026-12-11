<?php

namespace App\Domain\Students\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Paused = 'paused';
    case Ended = 'ended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Paused => 'Pausado',
            self::Ended => 'Encerrado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Active => 'bg-emerald-500/15 text-emerald-300',
            self::Paused => 'bg-amber-500/15 text-amber-300',
            self::Ended => 'bg-white/5 text-davi-silver',
        };
    }
}
