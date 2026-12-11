<?php

namespace App\Domain\Privacy\Actions;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Services\AuditLogger;
use App\Domain\Leads\Support\Phone;
use App\Domain\Privacy\Enums\DataRequestKind;
use App\Domain\Privacy\Models\DataRequest;
use Carbon\CarbonImmutable;

/**
 * Registra o pedido do titular feito pelo site, com prazo de resposta.
 */
class ReceiveDataRequest
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{kind: string, name: string, phone?: ?string, email?: ?string, details?: ?string}  $data
     */
    public function handle(array $data, ?string $ip): DataRequest
    {
        $request = DataRequest::query()->create([
            'kind' => DataRequestKind::from($data['kind']),
            'name' => trim($data['name']),
            'phone' => Phone::normalize($data['phone'] ?? null),
            'email' => filled($data['email'] ?? null) ? mb_strtolower(trim($data['email'])) : null,
            'details' => filled($data['details'] ?? null) ? trim($data['details']) : null,
            'due_on' => CarbonImmutable::today()->addDays((int) config('dxavier.privacy.response_days')),
            'ip' => $ip,
        ]);

        $this->audit->record(AuditEvent::DataRequestReceived, $request, ['kind' => $request->kind->value]);

        return $request;
    }
}
