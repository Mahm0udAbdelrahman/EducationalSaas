<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamResult>
 */
class ExamResultFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'student_id' => Student::factory(),
            'score' => (string) fake()->numberBetween(5, 20),
            'was_absent' => false,
        ];
    }

    public function absent(): static
    {
        return $this->state(fn (): array => ['score' => null, 'was_absent' => true]);
    }
}
