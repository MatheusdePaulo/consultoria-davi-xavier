<?php

namespace App\Domain\Marketing\Enums;

enum PostStatus: string
{
    case Idea = 'idea';
    case Producing = 'producing';
    case Scheduled = 'scheduled';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Idea => 'Ideia',
            self::Producing => 'Produzindo',
            self::Scheduled => 'Agendado',
            self::Published => 'Publicado',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Idea => 'bg-white/5 text-davi-silver',
            self::Producing => 'bg-amber-500/15 text-amber-300',
            self::Scheduled => 'bg-sky-500/15 text-sky-300',
            self::Published => 'bg-emerald-500/15 text-emerald-300',
        };
    }
}
