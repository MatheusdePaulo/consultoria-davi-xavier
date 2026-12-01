<?php

namespace App\Domain\Core\Enums;

enum UserRole: string
{
    case Owner = 'owner';
    case Assistant = 'assistant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Dono (Davi)',
            self::Assistant => 'Assistente',
        };
    }
}
