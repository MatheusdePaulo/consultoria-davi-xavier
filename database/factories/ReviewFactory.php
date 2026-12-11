<?php

namespace Database\Factories;

use App\Domain\Marketing\Enums\ReviewSource;
use App\Domain\Marketing\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'author_name' => fake()->firstName(),
            'rating' => 5,
            'body' => fake()->paragraph(),
            'source' => ReviewSource::WhatsApp,
            'received_on' => now()->toDateString(),
        ];
    }

    /**
     * O aluno autorizou publicar.
     */
    public function authorized(): static
    {
        return $this->state(fn (array $attributes) => ['authorized_at' => now()]);
    }
}
