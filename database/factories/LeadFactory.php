<?php

namespace Database\Factories;

use App\Domain\Leads\Enums\LeadPotential;
use App\Domain\Leads\Enums\LeadSource;
use App\Domain\Leads\Enums\LeadStage;
use App\Domain\Leads\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Lead "solto" (sem eventos). Para leads que contam nas métricas, use as actions
 * CreateLead / ChangeLeadStage, que gravam a linha do tempo.
 *
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+55859'.fake()->unique()->numerify('########'),
            'email' => fake()->optional()->safeEmail(),
            'source' => fake()->randomElement(LeadSource::cases()),
            'stage' => LeadStage::New,
            'potential' => fake()->optional()->randomElement(LeadPotential::cases()),
        ];
    }

    public function stage(LeadStage $stage): static
    {
        return $this->state(fn (array $attributes) => ['stage' => $stage]);
    }
}
