<?php

namespace App\Domain\Metrics\Support;

use App\Domain\Metrics\Enums\Metric;

/**
 * Indicadores do "Compilado". Cada taxa é UMA divisão (a planilha antiga dividia o no-show duas vezes)
 * e fica null quando o divisor é zero (na tela aparece "—" em vez de #DIV/0!).
 */
final class Indicators
{
    public function __construct(
        public readonly int $salesTotal,
        public readonly ?float $responseRate,
        public readonly ?float $noShowRate,
        public readonly ?float $salesNewShare,
        public readonly ?float $salesFollowUpShare,
        public readonly ?float $conversion,
        public readonly ?float $cashToGross,
    ) {}

    /**
     * @param  array<string, int>  $totals  chave = Metric::value
     */
    public static function fromTotals(array $totals): self
    {
        $get = fn (Metric $metric): int => $totals[$metric->value] ?? 0;
        $salesTotal = $get(Metric::SalesNew) + $get(Metric::SalesFollowUp);

        return new self(
            salesTotal: $salesTotal,
            responseRate: self::ratio($get(Metric::Responses), $get(Metric::Welcomes)),
            noShowRate: self::ratio($get(Metric::NoShows), $get(Metric::Scheduled)),
            salesNewShare: self::ratio($get(Metric::SalesNew), $salesTotal),
            salesFollowUpShare: self::ratio($get(Metric::SalesFollowUp), $salesTotal),
            conversion: self::ratio($salesTotal, $get(Metric::Attended)),
            cashToGross: self::ratio($get(Metric::CashRevenue), $get(Metric::GrossRevenue)),
        );
    }

    public static function percent(?float $ratio): string
    {
        return $ratio === null ? '—' : number_format($ratio * 100, 1, ',', '.').'%';
    }

    private static function ratio(int $numerator, int $denominator): ?float
    {
        return $denominator === 0 ? null : $numerator / $denominator;
    }
}
