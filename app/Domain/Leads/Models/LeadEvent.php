<?php

namespace App\Domain\Leads\Models;

use App\Domain\Leads\Enums\LeadEventType;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Metrics\Support\MetricsCache;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Linha do tempo do lead. Os eventos de mudança de etapa são a fonte das métricas
 * (Agendado, Realizado, No-show, Boas-vindas e Respostas do funil), contados pelo occurred_at.
 */
#[Fillable(['lead_id', 'user_id', 'type', 'from_stage', 'to_stage', 'body', 'occurred_at'])]
class LeadEvent extends Model
{
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::saved(fn () => MetricsCache::flush());
        static::deleted(fn () => MetricsCache::flush());
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => LeadEventType::class,
            'from_stage' => LeadStage::class,
            'to_stage' => LeadStage::class,
            'occurred_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
