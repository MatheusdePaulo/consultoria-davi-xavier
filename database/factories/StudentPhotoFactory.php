<?php

namespace Database\Factories;

use App\Domain\Students\Models\Student;
use App\Domain\Students\Models\StudentPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentPhoto>
 */
class StudentPhotoFactory extends Factory
{
    protected $model = StudentPhoto::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'path' => StudentPhoto::FOLDER.'/'.fake()->uuid().'.jpg',
            'taken_on' => fake()->dateTimeBetween('-6 months')->format('Y-m-d'),
        ];
    }
}
