<?php

namespace Database\Factories;

use App\Domain\Students\Enums\StudentStatus;
use App\Domain\Students\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    protected $model = Student::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => '+55859'.fake()->unique()->numerify('########'),
            'email' => fake()->optional()->safeEmail(),
            'status' => StudentStatus::Active,
        ];
    }

    public function status(StudentStatus $status): static
    {
        return $this->state(fn (array $attributes) => ['status' => $status]);
    }
}
