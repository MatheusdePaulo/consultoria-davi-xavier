<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Enums\AuditEvent;
use App\Domain\Core\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Registra ações na auditoria. Remove automaticamente as chaves sensíveis
 * (config dxavier.security.audit_redacted_keys) antes de gravar.
 */
class AuditLogger
{
    public function __construct(
        private Request $request,
        private AuthFactory $auth,
    ) {}

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(AuditEvent $event, ?Model $subject = null, array $properties = [], ?User $actor = null): AuditLog
    {
        $actor ??= $this->auth->guard()->user();

        return AuditLog::create([
            'user_id' => $actor?->getKey(),
            'event' => $event->value,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => $properties === [] ? null : $this->redact($properties),
            'ip_address' => $this->request->ip(),
        ]);
    }

    /**
     * Diferença "antes → depois" de um model salvo, já sem campos sensíveis.
     *
     * @return array<string, array{from: mixed, to: mixed}>
     */
    public function changesOf(Model $model): array
    {
        $changes = [];

        foreach ($model->getChanges() as $key => $value) {
            if ($key === $model->getUpdatedAtColumn()) {
                continue;
            }

            $changes[$key] = ['from' => $model->getOriginal($key), 'to' => $value];
        }

        return $this->redact($changes);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function redact(array $data): array
    {
        $redacted = config('dxavier.security.audit_redacted_keys', []);

        foreach ($data as $key => $value) {
            if (in_array($key, $redacted, true)) {
                unset($data[$key]);

                continue;
            }

            if (is_array($value)) {
                $data[$key] = $this->redact($value);
            }
        }

        return $data;
    }
}
