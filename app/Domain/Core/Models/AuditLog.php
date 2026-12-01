<?php

namespace App\Domain\Core\Models;

use App\Domain\Core\Enums\AuditEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Registro de auditoria (quem fez o quê, quando). Só é criado — nunca editado.
 * Use App\Domain\Core\Services\AuditLogger para registrar (ele remove dados sensíveis).
 */
#[Fillable(['user_id', 'event', 'subject_type', 'subject_id', 'properties', 'ip_address'])]
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Rótulo em português do evento (para a tela de auditoria).
     */
    public function eventLabel(): string
    {
        return AuditEvent::tryFrom($this->event)?->label() ?? $this->event;
    }

    /**
     * @param  Builder<AuditLog>  $query
     */
    #[Scope]
    protected function latestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }
}
