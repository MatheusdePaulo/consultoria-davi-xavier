<?php

namespace App\Domain\Metrics\Services;

use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\MonthWeeks;
use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Enums\SaleType;
use App\Domain\Leads\Models\LeadEvent;
use App\Domain\Leads\Models\Sale;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\DailyEntry;
use App\Domain\Metrics\Support\Indicators;
use App\Domain\Metrics\Support\MetricsCache;
use App\Domain\Metrics\Support\MonthReport;
use App\Domain\Students\Models\Payment;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Calcula todos os indicadores da antiga planilha a partir dos dados do sistema:
 *   - eventos de mudança de etapa dos leads (boas-vindas, respostas, agendado, realizado, no-show);
 *   - vendas (vendas novas, vendas FUP e Fat. Bruto);
 *   - parcelas pagas dos alunos (Fat. Caixa, no dia do pagamento);
 *   - registro do dia (boas-vindas/respostas fora do CRM, outros recebimentos de caixa e o histórico importado).
 */
class MetricsCalculator
{
    /**
     * Etapa do funil → indicador que ela alimenta.
     *
     * @var array<string, Metric>
     */
    private const STAGE_METRICS = [
        'welcomed' => Metric::Welcomes,
        'responded' => Metric::Responses,
        'scheduled' => Metric::Scheduled,
        'attended' => Metric::Attended,
        'no_show' => Metric::NoShows,
    ];

    public function __construct(private Settings $settings) {}

    public function month(CarbonInterface $month): MonthReport
    {
        $first = CarbonImmutable::instance($month)->startOfMonth();

        // Só os números por dia vão para o cache (array simples): o resto é recalculado na hora.
        $days = MetricsCache::remember("days.{$first->format('Y-m')}", fn (): array => $this->collectDays($first));

        $weeks = [];
        foreach (MonthWeeks::fromSpec((string) $this->settings->get('metrics.week_ranges'))->forMonth($first) as $index => $week) {
            $totals = MonthReport::emptyRow();
            for ($day = $week['start']; $day->lte($week['end']); $day = $day->addDay()) {
                foreach ($days[$day->toDateString()] as $metric => $value) {
                    $totals[$metric] += $value;
                }
            }

            $weeks[] = ['label' => 'Sem. '.($index + 1), 'start' => $week['start'], 'end' => $week['end'], 'totals' => $totals];
        }

        $totals = MonthReport::emptyRow();
        foreach ($days as $values) {
            foreach ($values as $metric => $value) {
                $totals[$metric] += $value;
            }
        }

        return new MonthReport($first, $days, $weeks, $totals, Indicators::fromTotals($totals));
    }

    /**
     * @return array<string, array<string, int>>
     */
    private function collectDays(CarbonImmutable $first): array
    {
        $last = $first->endOfMonth();
        $days = [];

        for ($day = $first; $day->lte($last); $day = $day->addDay()) {
            $days[$day->toDateString()] = MonthReport::emptyRow();
        }

        $this->addStageEvents($days, $first, $last);
        $this->addSales($days, $first, $last);
        $this->addStudentPayments($days, $first, $last);
        $this->addDailyEntries($days, $first, $last);

        return $days;
    }

    /**
     * @param  array<string, array<string, int>>  $days
     */
    private function addStageEvents(array &$days, CarbonImmutable $first, CarbonImmutable $last): void
    {
        $rows = LeadEvent::query()
            ->selectRaw('DATE(occurred_at) as day, to_stage, COUNT(*) as total')
            ->where('type', LeadEventType::StageChanged)
            ->whereIn('to_stage', array_keys(self::STAGE_METRICS))
            ->whereBetween('occurred_at', [$first->startOfDay(), $last->endOfDay()])
            ->groupBy(DB::raw('DATE(occurred_at)'), 'to_stage')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $stage = $row->to_stage instanceof LeadStage ? $row->to_stage->value : $row->to_stage;
            $days[$row->day][self::STAGE_METRICS[$stage]->value] += (int) $row->total;
        }
    }

    /**
     * @param  array<string, array<string, int>>  $days
     */
    private function addSales(array &$days, CarbonImmutable $first, CarbonImmutable $last): void
    {
        $rows = Sale::query()
            ->selectRaw('DATE(sold_on) as day, type, COUNT(*) as total, SUM(amount_cents) as amount')
            ->whereBetween('sold_on', [$first->startOfDay(), $last->endOfDay()])
            ->groupBy(DB::raw('DATE(sold_on)'), 'type')
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $metric = $row->type === SaleType::FollowUp->value ? Metric::SalesFollowUp : Metric::SalesNew;
            $days[$row->day][$metric->value] += (int) $row->total;
            $days[$row->day][Metric::GrossRevenue->value] += (int) $row->amount;
        }
    }

    /**
     * @param  array<string, array<string, int>>  $days
     */
    private function addStudentPayments(array &$days, CarbonImmutable $first, CarbonImmutable $last): void
    {
        $rows = Payment::query()
            ->selectRaw('DATE(paid_on) as day, SUM(amount_cents) as amount')
            ->whereNotNull('paid_on')
            ->whereBetween('paid_on', [$first->startOfDay(), $last->endOfDay()])
            ->where('paid_on', '<=', CarbonImmutable::today()->endOfDay())   // cartão: a parcela de data futura só entra quando o dia chega
            ->groupBy(DB::raw('DATE(paid_on)'))
            ->toBase()
            ->get();

        foreach ($rows as $row) {
            $days[$row->day][Metric::CashRevenue->value] += (int) $row->amount;
        }
    }

    /**
     * @param  array<string, array<string, int>>  $days
     */
    private function addDailyEntries(array &$days, CarbonImmutable $first, CarbonImmutable $last): void
    {
        $entries = DailyEntry::query()
            ->whereBetween('date', [$first->startOfDay(), $last->endOfDay()])
            ->toBase()
            ->get();

        foreach ($entries as $entry) {
            $day = substr((string) $entry->date, 0, 10);
            $days[$day][Metric::Welcomes->value] += (int) $entry->welcomes;
            $days[$day][Metric::Responses->value] += (int) $entry->responses;
            $days[$day][Metric::CashRevenue->value] += (int) $entry->cash_revenue_cents;
            $days[$day][Metric::Scheduled->value] += (int) $entry->legacy_scheduled;
            $days[$day][Metric::Attended->value] += (int) $entry->legacy_attended;
            $days[$day][Metric::NoShows->value] += (int) $entry->legacy_no_shows;
            $days[$day][Metric::SalesNew->value] += (int) $entry->legacy_sales_new;
            $days[$day][Metric::SalesFollowUp->value] += (int) $entry->legacy_sales_follow_up;
            $days[$day][Metric::GrossRevenue->value] += (int) $entry->legacy_gross_revenue_cents;
        }
    }
}
