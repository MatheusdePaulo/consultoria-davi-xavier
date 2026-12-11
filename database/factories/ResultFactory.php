<?php

namespace Database\Factories;

use App\Domain\Results\Enums\AuthorizationStatus;
use App\Domain\Results\Models\Result;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Result>
 */
class ResultFactory extends Factory
{
    protected $model = Result::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'display_name' => fake()->firstName().', '.fake()->numberBetween(20, 55),
            'period_label' => '16 semanas',
            'before_path' => 'results/before-'.fake()->uuid().'.jpg',
            'after_path' => 'results/after-'.fake()->uuid().'.jpg',
        ];
    }

    /**
     * Com o termo assinado anexado.
     */
    public function authorized(): static
    {
        return $this->state(fn (array $attributes) => [
            'authorization' => AuthorizationStatus::Granted,
            'authorized_at' => now(),
            'authorization_path' => 'results/terms/'.fake()->uuid().'.pdf',
        ]);
    }
}
