<?php

namespace App\Domain\Leads\Actions;

use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Enums\SaleType;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\Sale;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Registra a venda e move o lead para "Venda".
 * Venda FUP x venda nova é automático: lead que passou pela etapa FUP gera "Venda FUP".
 */
class RegisterSale
{
    public function __construct(private ChangeLeadStage $changeStage) {}

    public function handle(Lead $lead, int $amountCents, CarbonInterface $soldOn, ?User $actor = null, ?string $notes = null): Sale
    {
        return DB::transaction(function () use ($lead, $amountCents, $soldOn, $actor, $notes): Sale {
            $sale = $lead->sales()->create([
                'user_id' => $actor?->getKey(),
                'type' => $lead->went_through_followup ? SaleType::FollowUp : SaleType::New,
                'amount_cents' => $amountCents,
                'sold_on' => $soldOn->toDateString(),
                'notes' => $notes,
            ]);

            $this->changeStage->handle($lead, LeadStage::Won, $actor, $soldOn->isToday() ? now() : $soldOn->setTime(12, 0));

            return $sale;
        });
    }
}
