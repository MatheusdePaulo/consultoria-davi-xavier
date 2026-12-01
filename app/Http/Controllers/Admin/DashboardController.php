<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Core\Models\AuditLog;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Services\GoalProgress;
use App\Domain\Metrics\Services\MetricsCalculator;
use App\Http\Controllers\Admin\Metrics\MonthParameter;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Visão geral do mês: KPIs (com comparação ao mês anterior), funil, gráficos, metas e atividade recente.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request, MetricsCalculator $metrics, GoalProgress $goals): View
    {
        $month = MonthParameter::from($request);
        $report = $metrics->month($month);
        $previous = $metrics->month($month->subMonthNoOverflow());
        $canSeeMoney = $request->user()->can('access-finance');

        $kpis = [Metric::Welcomes, Metric::Responses, Metric::Scheduled, Metric::Attended, Metric::NoShows, Metric::SalesNew, Metric::SalesFollowUp];
        if ($canSeeMoney) {
            array_push($kpis, Metric::GrossRevenue, Metric::CashRevenue);
        }

        $funnel = [
            Metric::Welcomes, Metric::Responses, Metric::Scheduled, Metric::Attended,
        ];

        return view('admin.dashboard', [
            'month' => $month,
            'report' => $report,
            'previous' => $previous,
            'kpis' => $kpis,
            'funnel' => $funnel,
            'canSeeMoney' => $canSeeMoney,
            'goals' => array_values(array_filter($goals->forReport($report), fn (array $goal): bool => $canSeeMoney || ! $goal['metric']->isMoney())),
            'followUpDue' => Lead::query()->followUpDue()->orderBy('next_followup_at')->limit(5)->get(['id', 'name', 'stage', 'next_followup_at']),
            'openLeads' => Lead::query()->whereNotIn('stage', [LeadStage::Won, LeadStage::Lost])->count(),
            'recentActivity' => $request->user()->can('view-audit-log')
                ? AuditLog::query()->with('user:id,name')->latestFirst()->limit(6)->get()
                : collect(),
        ]);
    }
}
