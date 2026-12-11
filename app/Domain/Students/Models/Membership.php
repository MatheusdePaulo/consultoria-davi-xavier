<?php

namespace App\Domain\Students\Models;

use App\Domain\Students\Enums\MembershipKind;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Período de acompanhamento. Criado só pela action StartMembership (que gera as parcelas).
 */
#[Fillable(['student_id', 'plan_id', 'plan_name', 'kind', 'starts_on', 'ends_on', 'price_cents', 'created_by'])]
class Membership extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => MembershipKind::class,
            'starts_on' => 'immutable_date',
            'ends_on' => 'immutable_date',
            'price_cents' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('installment');
    }

    /**
     * Dias até o fim do período (negativo = já terminou).
     */
    public function daysLeft(): int
    {
        return (int) CarbonImmutable::today()->diffInDays($this->ends_on, false);
    }

    public function isEnded(): bool
    {
        return $this->ends_on->lt(CarbonImmutable::today());
    }
}
