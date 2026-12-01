<?php

namespace App\Domain\Metrics\Models;

use App\Domain\Metrics\Support\MetricsCache;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Registro do dia: o que não vem do funil. As colunas legacy_* vêm só do importador da planilha.
 */
#[Fillable([
    'date', 'welcomes', 'responses', 'cash_revenue_cents', 'notes', 'updated_by',
    'legacy_scheduled', 'legacy_attended', 'legacy_no_shows', 'legacy_sales_new',
    'legacy_sales_follow_up', 'legacy_gross_revenue_cents', 'imported',
])]
class DailyEntry extends Model
{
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
            'date' => 'date',
            'welcomes' => 'integer',
            'responses' => 'integer',
            'cash_revenue_cents' => 'integer',
            'imported' => 'boolean',
        ];
    }
}
