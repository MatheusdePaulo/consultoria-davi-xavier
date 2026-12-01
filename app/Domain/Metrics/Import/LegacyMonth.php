<?php

namespace App\Domain\Metrics\Import;

use App\Domain\Metrics\Enums\Metric;
use Carbon\CarbonImmutable;

/**
 * Um mês lido da planilha antiga, pronto para pré-visualizar e importar.
 */
final class LegacyMonth
{
    /**
     * @param  array<string, array<string, int>>  $days  'Y-m-d' => [metric => valor] (dinheiro em centavos)
     * @param  list<array{name: string, phone: ?string, instagram: ?string, potential: ?string, next_step: ?string, objection: ?string}>  $leads
     * @param  list<string>  $warnings
     */
    public function __construct(
        public readonly string $sheetName,
        public readonly CarbonImmutable $month,
        public readonly array $days,
        public readonly array $leads,
        public readonly array $warnings,
    ) {}

    public function total(Metric $metric): int
    {
        return array_sum(array_map(fn (array $day): int => $day[$metric->value] ?? 0, $this->days));
    }
}
