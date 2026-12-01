<?php

namespace App\Domain\Leads\Enums;

enum LeadSource: string
{
    case Instagram = 'instagram';
    case Referral = 'referral';
    case Site = 'site';
    case Chatbot = 'chatbot';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::Referral => 'Indicação',
            self::Site => 'Site',
            self::Chatbot => 'Chatbot',
            self::Other => 'Outro',
        };
    }
}
