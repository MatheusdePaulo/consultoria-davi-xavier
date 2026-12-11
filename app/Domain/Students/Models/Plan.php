<?php

namespace App\Domain\Students\Models;

use Database\Factories\PlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Plano vendido. O valor e as parcelas são só sugestões para o novo período.
 */
#[UseFactory(PlanFactory::class)]
#[Fillable(['name', 'duration_months', 'price_cents', 'installments', 'is_active'])]
class Plan extends Model
{
    /** @use HasFactory<PlanFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'duration_months' => 'integer',
            'price_cents' => 'integer',
            'installments' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
