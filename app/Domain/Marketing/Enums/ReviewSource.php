<?php

namespace App\Domain\Marketing\Enums;

enum ReviewSource: string
{
    case WhatsApp = 'whatsapp';
    case Instagram = 'instagram';
    case Google = 'google';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::WhatsApp => 'WhatsApp',
            self::Instagram => 'Instagram',
            self::Google => 'Google',
            self::Other => 'Outro',
        };
    }
}
