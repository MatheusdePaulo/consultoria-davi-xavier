<?php

namespace App\Domain\Leads\Enums;

/**
 * Etapas do funil: novo → boas-vindas → respondeu → agendado → realizado → proposta → venda,
 * com as saídas no-show, perdido e FUP (follow-up).
 */
enum LeadStage: string
{
    case New = 'new';
    case Welcomed = 'welcomed';
    case Responded = 'responded';
    case Scheduled = 'scheduled';
    case Attended = 'attended';
    case Proposal = 'proposal';
    case Won = 'won';
    case NoShow = 'no_show';
    case Lost = 'lost';
    case FollowUp = 'follow_up';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo',
            self::Welcomed => 'Boas-vindas',
            self::Responded => 'Respondeu',
            self::Scheduled => 'Agendado',
            self::Attended => 'Realizado',
            self::Proposal => 'Proposta',
            self::Won => 'Venda',
            self::NoShow => 'No-show',
            self::Lost => 'Perdido',
            self::FollowUp => 'FUP',
        };
    }

    /**
     * Classes do selo (badge) da etapa.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Won => 'bg-emerald-500/15 text-emerald-300',
            self::Lost => 'bg-white/5 text-davi-silver',
            self::NoShow => 'bg-amber-500/15 text-amber-300',
            self::FollowUp => 'bg-sky-500/15 text-sky-300',
            default => 'bg-davi-red/15 text-red-200',
        };
    }

    /**
     * Lead ainda em negociação (entra no filtro "FUP vencido").
     */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Won, self::Lost], true);
    }

    /**
     * Etapas dos botões rápidos. "Venda" não aparece: só entra registrando a venda (com valor).
     *
     * @return list<self>
     */
    public static function quickTargets(): array
    {
        return [self::Welcomed, self::Responded, self::Scheduled, self::Attended, self::Proposal, self::NoShow, self::FollowUp, self::Lost];
    }
}
