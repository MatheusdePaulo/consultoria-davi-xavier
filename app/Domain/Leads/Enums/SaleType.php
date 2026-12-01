<?php

namespace App\Domain\Leads\Enums;

enum SaleType: string
{
    case New = 'new';
    case FollowUp = 'follow_up';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Venda nova',
            self::FollowUp => 'Venda FUP',
        };
    }
}
