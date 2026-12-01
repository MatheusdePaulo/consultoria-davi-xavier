<?php

namespace App\Domain\Metrics\Support;

use App\Domain\Metrics\Enums\Metric;
use Carbon\CarbonImmutable;

/**
 * Relatório de um mês: por dia, por semana (semanas configuráveis), total e indicadores.
 * Valores indexados por Metric::value; dinheiro em centavos.
 */
final class MonthReport
{
    /**
     * @param  array<string, array<string, int>>  $days  'Y-m-d' => [metric => valor]
     * @param  list<array{label: string, start: CarbonImmutable, end: CarbonImmutable, totals: array<string, int>}>  $weeks
     * @param  array<string, int>  $totals
     */
    public function __construct(
        public readonly CarbonImmutable $month,
        public readonly array $days,
        public readonly array $weeks,
        public readonly array $totals,
        public readonly Indicators $indicators,
    ) {}

    public function total(Metric $metric): int
    {
        return $this->totals[$metric->value] ?? 0;
    }

    /**
     * Série diária de um indicador (para o gráfico de linha).
     *
     * @return array<string, int>
     */
    public function series(Metric $metric): array
    {
        return array_map(fn (array $day): int => $day[$metric->value] ?? 0, $this->days);
    }

    /**
     * @return array<string, int>
     */
    public static function emptyRow(): array
    {
        return array_fill_keys(array_map(fn (Metric $metric): string => $metric->value, Metric::cases()), 0);
    }
}
