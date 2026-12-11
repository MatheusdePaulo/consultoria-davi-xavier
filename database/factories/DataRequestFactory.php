<?php

namespace Database\Factories;

use App\Domain\Privacy\Enums\DataRequestKind;
use App\Domain\Privacy\Models\DataRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DataRequest>
 */
class DataRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => DataRequestKind::Delete,
            'name' => fake()->name(),
            'phone' => '+55859'.fake()->numerify('########'),
            'email' => null,
            'details' => null,
            'due_on' => now()->addDays(15)->toDateString(),
            'ip' => fake()->ipv4(),
        ];
    }
}
