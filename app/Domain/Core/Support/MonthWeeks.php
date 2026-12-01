<?php

namespace App\Domain\Core\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Semanas do mês configuráveis, no formato "1-4,5-11,12-18,19-25,26-fim".
 * Regras: começa no dia 1, faixas seguidas (sem buraco nem sobreposição) e a última termina em "fim".
 */
final class MonthWeeks
{
    public const END_OF_MONTH = 'fim';

    /**
     * @param  list<array{start: int, end: int|null}>  $ranges  end null = último dia do mês
     */
    private function __construct(private array $ranges) {}

    public static function fromSpec(string $spec): self
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', mb_strtolower($spec))), fn (string $part): bool => $part !== ''));

        if ($parts === []) {
            throw new InvalidArgumentException('Informe pelo menos uma semana.');
        }

        $ranges = [];
        $expectedStart = 1;

        foreach ($parts as $index => $part) {
            if (! preg_match('/^(\d{1,2})\s*-\s*(\d{1,2}|'.self::END_OF_MONTH.')$/', $part, $match)) {
                throw new InvalidArgumentException("A semana \"{$part}\" não está no formato dia-dia (ex.: 5-11).");
            }

            $start = (int) $match[1];
            $end = $match[2] === self::END_OF_MONTH ? null : (int) $match[2];
            $isLast = $index === count($parts) - 1;

            if ($start !== $expectedStart) {
                throw new InvalidArgumentException("A semana \"{$part}\" deveria começar no dia {$expectedStart}.");
            }

            if ($end !== null && ($end < $start || $end > 31)) {
                throw new InvalidArgumentException("A semana \"{$part}\" tem um dia final inválido.");
            }

            if ($isLast && $end !== null) {
                throw new InvalidArgumentException('A última semana precisa terminar em "fim" (último dia do mês).');
            }

            if (! $isLast && $end === null) {
                throw new InvalidArgumentException('Só a última semana pode terminar em "fim".');
            }

            $ranges[] = ['start' => $start, 'end' => $end];
            $expectedStart = (int) $end + 1;
        }

        return new self($ranges);
    }

    public static function isValid(string $spec): bool
    {
        try {
            self::fromSpec($spec);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Semanas de um mês específico (faixas que começam depois do último dia são descartadas).
     *
     * @return list<array{start: CarbonImmutable, end: CarbonImmutable}>
     */
    public function forMonth(CarbonInterface $month): array
    {
        $first = CarbonImmutable::instance($month)->startOfMonth();
        $lastDay = $first->daysInMonth;
        $weeks = [];

        foreach ($this->ranges as $range) {
            if ($range['start'] > $lastDay) {
                break;
            }

            $endDay = min($range['end'] ?? $lastDay, $lastDay);
            $weeks[] = [
                'start' => $first->setDay($range['start']),
                'end' => $first->setDay($endDay)->endOfDay(),
            ];
        }

        return $weeks;
    }
}
