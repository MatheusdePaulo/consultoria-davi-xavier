<?php

namespace App\Domain\Metrics\Enums;

use App\Domain\Core\Support\Money;

/**
 * Indicadores contados da planilha de acompanhamento (todos derivados, nenhum digitado à mão
 * — exceto boas-vindas, respostas e caixa que não vieram do funil, lançados no Registro do dia).
 */
enum Metric: string
{
    case Welcomes = 'welcomes';
    case Responses = 'responses';
    case Scheduled = 'scheduled';
    case Attended = 'attended';
    case NoShows = 'no_shows';
    case SalesNew = 'sales_new';
    case SalesFollowUp = 'sales_follow_up';
    case GrossRevenue = 'gross_revenue_cents';
    case CashRevenue = 'cash_revenue_cents';

    public function label(): string
    {
        return match ($this) {
            self::Welcomes => 'Boas-vindas',
            self::Responses => 'Respostas',
            self::Scheduled => 'Agendado',
            self::Attended => 'Realizado',
            self::NoShows => 'No-show',
            self::SalesNew => 'Vendas',
            self::SalesFollowUp => 'Vendas FUP',
            self::GrossRevenue => 'Fat. Bruto',
            self::CashRevenue => 'Fat. Caixa',
        };
    }

    /**
     * Valor pronto para exibir (dinheiro em reais, contagens com separador de milhar).
     */
    public function format(int $value): string
    {
        return $this->isMoney() ? Money::format($value) : number_format($value, 0, ',', '.');
    }

    public function isMoney(): bool
    {
        return in_array($this, [self::GrossRevenue, self::CashRevenue], true);
    }
}
