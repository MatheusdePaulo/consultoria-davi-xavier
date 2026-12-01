<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\LeadEvent;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Desfaz a última mudança de etapa (clique errado): apaga o evento, volta a etapa anterior
 * e recalcula se o lead passou por FUP. Uma venda não é desfeita por aqui.
 */
class UndoLastStageChange
{
    public function handle(Lead $lead): LeadEvent
    {
        return DB::transaction(function () use ($lead): LeadEvent {
            $last = $lead->events()
                ->where('type', LeadEventType::StageChanged)
                ->orderByDesc('occurred_at')
                ->orderByDesc('id')
                ->first();

            if ($last === null || $last->to_stage !== $lead->stage) {
                throw new RuntimeException('Não há mudança de etapa para desfazer.');
            }

            if ($last->to_stage === LeadStage::Won) {
                throw new RuntimeException('Uma venda não pode ser desfeita por aqui.');
            }

            $last->delete();

            $lead->stage = $last->from_stage ?? LeadStage::New;
            $lead->went_through_followup = $lead->events()
                ->where('type', LeadEventType::StageChanged)
                ->where('to_stage', LeadStage::FollowUp)
                ->exists();
            $lead->save();

            return $last;
        });
    }
}
