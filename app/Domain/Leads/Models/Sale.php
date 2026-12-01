<?php

namespace App\Domain\Leads\Models;

use App\Domain\Leads\Enums\SaleType;
use App\Domain\Metrics\Support\MetricsCache;
use Database\Factories\SaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Venda registrada. O tipo (nova ou FUP) é definido automaticamente pela action RegisterSale.
 */
#[UseFactory(SaleFactory::class)]
#[Fillable(['lead_id', 'user_id', 'type', 'amount_cents', 'sold_on', 'notes'])]
class Sale extends Model
{
    /** @use HasFactory<SaleFactory> */
    use HasFactory;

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
            'type' => SaleType::class,
            'amount_cents' => 'integer',
            'sold_on' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Lead, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
