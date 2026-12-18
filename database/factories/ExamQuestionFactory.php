<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\ExamQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExamQuestion>
 */
class ExamQuestionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory()->online(),
            'sort_order' => 0,
            'body' => fake()->sentence().'؟',
            'options' => ['أ', 'ب', 'ج', 'د'],
            'correct_option' => 0,
            'marks' => '1.00',
        ];
    }
}
