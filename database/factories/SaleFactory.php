<?php

namespace Database\Factories;

use App\Domain\Leads\Enums\SaleType;
use App\Domain\Leads\Models\Lead;
use App\Domain\Leads\Models\Sale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sale>
 */
class SaleFactory extends Factory
{
    protected $model = Sale::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lead_id' => Lead::factory(),
            'type' => SaleType::New,
            'amount_cents' => 320000,
            'sold_on' => now()->toDateString(),
        ];
    }
}
