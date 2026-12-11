<?php

namespace App\Domain\Marketing\Enums;

enum PostChannel: string
{
    case Feed = 'feed';
    case Reels = 'reels';
    case Stories = 'stories';
    case WhatsApp = 'whatsapp';
    case YouTube = 'youtube';
    case TikTok = 'tiktok';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Feed => 'Feed',
            self::Reels => 'Reels',
            self::Stories => 'Stories',
            self::WhatsApp => 'Status do WhatsApp',
            self::YouTube => 'YouTube',
            self::TikTok => 'TikTok',
            self::Other => 'Outro',
        };
    }
}
