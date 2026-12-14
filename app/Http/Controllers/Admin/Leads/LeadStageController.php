<?php

namespace App\Http\Controllers\Admin\Leads;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Leads\Actions\ChangeLeadStage;
use App\Domain\Leads\Actions\UndoLastStageChange;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Leads\ChangeLeadStageRequest;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

/**
 * Etapa do lead como recurso: store = mudar de etapa, destroy = desfazer a última mudança.
 * Ao agendar, o dia da call (pode ser futuro) vira o próximo follow-up do lead;
 * a data "Quando" continua sendo o dia em que a mudança entra nas métricas.
 */
class LeadStageController extends Controller
{
    public function store(ChangeLeadStageRequest $request, Lead $lead, ChangeLeadStage $changeStage, AuditLogger $audit): RedirectResponse
    {
        $to = LeadStage::from($request->validated('stage'));
        $occurredOn = $request->validated('occurred_on');
        $occurredAt = $occurredOn !== null && ! CarbonImmutable::parse($occurredOn)->isToday()
            ? CarbonImmutable::parse($occurredOn)->setTime(12, 0)
            : null;

        $from = $lead->stage;
        $event = $changeStage->handle($lead, $to, $request->user(), $occurredAt, $request->validated('note'));

        if ($event === null) {
            return back()->with('status', "O lead já está em {$to->label()}.");
        }

        $callOn = $request->validated('call_on');

        if ($to === LeadStage::Scheduled && $callOn !== null) {
            $lead->update(['next_followup_at' => CarbonImmutable::parse($callOn)->setTime(12, 0)]);
        }

        $audit->record(AuditEvent::LeadStageChanged, $lead, ['from' => $from->value, 'to' => $to->value]);

        return back()->with('status', "Etapa alterada para {$to->label()}.");
    }

    public function destroy(Request $request, Lead $lead, UndoLastStageChange $undo, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('update', $lead);

        try {
            $event = $undo->handle($lead);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['stage' => $exception->getMessage()]);
        }

        $audit->record(AuditEvent::LeadStageUndone, $lead, ['undone' => $event->to_stage?->value, 'back_to' => $lead->stage->value]);

        return back()->with('status', "Etapa desfeita. O lead voltou para {$lead->stage->label()}.");
    }
}
