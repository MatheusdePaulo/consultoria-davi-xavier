<?php

namespace App\Domain\Leads\Enums;

enum LeadEventType: string
{
    case Created = 'created';
    case StageChanged = 'stage_changed';
    case Note = 'note';
    case Contact = 'contact';

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Lead criado',
            self::StageChanged => 'Mudou de etapa',
            self::Note => 'Anotação',
            self::Contact => 'Contato',
        };
    }
}
