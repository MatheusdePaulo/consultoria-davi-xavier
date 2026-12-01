<?php

namespace App\Domain\Metrics\Models;

use App\Domain\Metrics\Enums\Metric;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['month', 'metric', 'target'])]
class MonthlyGoal extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'month' => 'date',
            'metric' => Metric::class,
            'target' => 'integer',
        ];
    }
}
