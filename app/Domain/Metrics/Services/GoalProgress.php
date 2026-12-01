<?php

namespace App\Domain\Metrics\Services;

use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\MonthlyGoal;
use App\Domain\Metrics\Support\MonthReport;
use Carbon\CarbonImmutable;

/**
 * Progresso das metas do mês e alerta de ritmo: no mês corrente, compara o realizado com o
 * esperado até hoje (meta × dias passados ÷ dias do mês).
 */
class GoalProgress
{
    /**
     * @return list<array{metric: Metric, target: int, actual: int, ratio: float, expected: ?int, behind: bool}>
     */
    public function forReport(MonthReport $report, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $isCurrentMonth = $report->month->isSameMonth($today);
        $elapsedShare = $isCurrentMonth ? $today->day / $report->month->daysInMonth : null;

        $goals = MonthlyGoal::query()
            ->whereDate('month', $report->month->toDateString())
            ->where('target', '>', 0)
            ->get();

        $items = [];
        foreach (Metric::cases() as $metric) {
            $goal = $goals->first(fn (MonthlyGoal $goal): bool => $goal->metric === $metric);

            if ($goal === null) {
                continue;
            }

            $actual = $report->total($metric);
            $expected = $elapsedShare !== null ? (int) floor($goal->target * $elapsedShare) : null;

            $items[] = [
                'metric' => $metric,
                'target' => $goal->target,
                'actual' => $actual,
                'ratio' => min(1, $actual / $goal->target),
                'expected' => $expected,
                'behind' => $expected !== null && $actual < $expected,
            ];
        }

        return $items;
    }
}
