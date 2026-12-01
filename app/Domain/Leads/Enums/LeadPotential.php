<?php

namespace App\Domain\Leads\Enums;

use Illuminate\Support\Str;

enum LeadPotential: string
{
    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';

    public function label(): string
    {
        return match ($this) {
            self::High => 'Alto',
            self::Medium => 'Médio',
            self::Low => 'Baixo',
        };
    }

    public static function fromLabel(string $label): ?self
    {
        $normalized = Str::lower(Str::ascii(trim($label)));

        return match ($normalized) {
            'alto', 'alta' => self::High,
            'medio', 'media' => self::Medium,
            'baixo', 'baixa' => self::Low,
            default => null,
        };
    }
}
