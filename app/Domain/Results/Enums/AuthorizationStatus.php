<?php

namespace App\Domain\Results\Enums;

enum AuthorizationStatus: string
{
    case Pending = 'pending';
    case Granted = 'granted';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Sem autorização',
            self::Granted => 'Autorizado',
            self::Revoked => 'Autorização revogada',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Pending => 'bg-amber-500/15 text-amber-300',
            self::Granted => 'bg-sky-500/15 text-sky-300',
            self::Revoked => 'bg-red-500/15 text-red-300',
        };
    }
}
