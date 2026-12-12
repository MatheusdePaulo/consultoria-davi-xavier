<?php

namespace App\Http\Controllers\Admin\Metrics;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Core\Services\Settings;
use App\Domain\Core\Support\MonthWeeks;
use App\Domain\Metrics\Enums\Metric;
use App\Domain\Metrics\Models\MonthlyGoal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Metrics\UpdateGoalsRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Automação: metas do mês, semanas e importador da planilha antiga.
 * As mensagens para o WhatsApp ficam com a Assistente de vendas; os textos já salvos continuam nos botões do lead e do aluno.
 */
class AutomationController extends Controller
{
    public function edit(Request $request, Settings $settings): View
    {
        Gate::authorize('manage-settings');

        $month = MonthParameter::from($request);
        $goals = MonthlyGoal::query()->whereDate('month', $month->toDateString())->get()
            ->mapWithKeys(fn (MonthlyGoal $goal): array => [$goal->metric->value => $goal->target]);

        return view('admin.automation.edit', [
            'month' => $month,
            'goals' => $goals,
            'metrics' => Metric::cases(),
            'settings' => $settings->all(),
            'weeks' => MonthWeeks::fromSpec((string) $settings->get('metrics.week_ranges'))->forMonth($month),
        ]);
    }

    public function updateGoals(UpdateGoalsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $month = CarbonImmutable::createFromFormat('!Y-m', $request->validated('month'))->startOfMonth();

        foreach ($request->targets() as $metric => $target) {
            $goal = MonthlyGoal::query()->whereDate('month', $month->toDateString())->where('metric', $metric)->first();

            if ($target === null || $target === 0) {
                $goal?->delete();

                continue;
            }

            ($goal ?? new MonthlyGoal(['month' => $month->toDateString(), 'metric' => $metric]))->fill(['target' => $target])->save();
        }

        $audit->record(AuditEvent::GoalsUpdated, properties: ['month' => $month->format('Y-m'), 'targets' => array_filter($request->targets())]);

        return redirect()->route('admin.automation.edit', ['mes' => $month->format('Y-m')])->with('status', 'Metas salvas.');
    }
}
