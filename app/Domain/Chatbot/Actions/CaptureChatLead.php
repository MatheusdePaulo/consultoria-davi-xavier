<?php

namespace App\Domain\Chatbot\Actions;

use App\Domain\Leads\Actions\CreateLead;
use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Support\Phone;
use Illuminate\Support\Facades\DB;

/**
 * Lead que concluiu a triagem no /chat (com consentimento LGPD).
 * Telefone que já existe no funil não duplica: a triagem entra como anotação no lead existente.
 */
class CaptureChatLead
{
    public const CONSENT_VERSION = 'chat-v1';

    public function __construct(private CreateLead $createLead) {}

    /**
     * @param  array{name: string, phone: string, goal?: ?string, format?: ?string, routine?: ?string}  $data
     */
    public function handle(array $data, ?string $ip): Lead
    {
        return DB::transaction(function () use ($data, $ip): Lead {
            $phone = Phone::normalize($data['phone']);
            $summary = $this->summary($data);
            $existing = Lead::query()->where('phone', $phone)->first();

            if ($existing !== null) {
                $existing->events()->create([
                    'type' => LeadEventType::Note,
                    'body' => "Voltou pelo chat do site. {$summary}",
                    'occurred_at' => now(),
                ]);
                $existing->forceFill(['consented_at' => now(), 'consent_ip' => $ip, 'consent_version' => self::CONSENT_VERSION])->save();

                return $existing;
            }

            $lead = $this->createLead->handle([
                'name' => $data['name'],
                'phone' => $phone,
                'source' => LeadSource::Chatbot,
                'next_step' => 'Chamar no WhatsApp (veio do chat do site)',
                'notes' => $summary,
            ]);
            $lead->forceFill(['consented_at' => now(), 'consent_ip' => $ip, 'consent_version' => self::CONSENT_VERSION])->save();

            return $lead;
        });
    }

    /**
     * @param  array<string, ?string>  $data
     */
    private function summary(array $data): string
    {
        return collect(['Objetivo' => $data['goal'] ?? null, 'Atendimento' => $data['format'] ?? null, 'Rotina' => $data['routine'] ?? null])
            ->filter()
            ->map(fn (string $value, string $label): string => "{$label}: {$value}.")
            ->implode(' ');
    }
}
