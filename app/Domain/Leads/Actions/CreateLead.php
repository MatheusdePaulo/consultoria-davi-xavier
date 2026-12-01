<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Cria o lead já com o evento "Lead criado" na linha do tempo.
 * Se ele já entra numa etapa do funil (ex.: boas-vindas enviadas), registra também a mudança de etapa.
 */
class CreateLead
{
    public function __construct(private ChangeLeadStage $changeStage) {}

    /**
     * @param  array<string, mixed>  $data  campos preenchíveis de Lead + 'source'
     */
    public function handle(array $data, LeadStage $stage = LeadStage::New, ?User $actor = null, ?CarbonInterface $occurredAt = null): Lead
    {
        return DB::transaction(function () use ($data, $stage, $actor, $occurredAt): Lead {
            $lead = new Lead($data);
            $lead->phone = Phone::normalize($data['phone'] ?? null);
            $lead->source = $data['source'];
            $lead->stage = LeadStage::New;
            $lead->save();

            $lead->events()->create([
                'type' => LeadEventType::Created,
                'user_id' => $actor?->getKey(),
                'to_stage' => LeadStage::New,
                'occurred_at' => $occurredAt ?? now(),
            ]);

            if ($stage !== LeadStage::New) {
                $this->changeStage->handle($lead, $stage, $actor, $occurredAt);
            }

            return $lead;
        });
    }
}
