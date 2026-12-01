<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadEvent;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Muda a etapa do lead e grava o evento (é ele que alimenta as métricas, pela data occurred_at).
 * Passar por FUP marca o lead: uma venda depois disso conta como "Venda FUP".
 */
class ChangeLeadStage
{
    public function handle(Lead $lead, LeadStage $to, ?User $actor = null, ?CarbonInterface $occurredAt = null, ?string $note = null): ?LeadEvent
    {
        if ($lead->stage === $to) {
            return null;
        }

        return DB::transaction(function () use ($lead, $to, $actor, $occurredAt, $note): LeadEvent {
            $event = $lead->events()->create([
                'type' => LeadEventType::StageChanged,
                'user_id' => $actor?->getKey(),
                'from_stage' => $lead->stage,
                'to_stage' => $to,
                'body' => $note !== null && trim($note) !== '' ? trim($note) : null,
                'occurred_at' => $occurredAt ?? now(),
            ]);

            $lead->stage = $to;

            if ($to === LeadStage::FollowUp) {
                $lead->went_through_followup = true;
            }

            $lead->save();

            return $event;
        });
    }
}
