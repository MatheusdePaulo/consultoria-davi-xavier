<?php

namespace Database\Factories;

use App\Domain\Marketing\Enums\PostChannel;
use App\Domain\Marketing\Enums\PostStatus;
use App\Domain\Marketing\Models\MarketingPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MarketingPost>
 */
class MarketingPostFactory extends Factory
{
    protected $model = MarketingPost::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'channel' => fake()->randomElement(PostChannel::cases()),
            'status' => PostStatus::Idea,
            'scheduled_on' => now()->toDateString(),
        ];
    }
}
