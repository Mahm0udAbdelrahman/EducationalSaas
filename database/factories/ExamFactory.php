<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\StudyGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'study_group_id' => StudyGroup::factory(),
            'title' => 'امتحان '.fake()->unique()->numberBetween(1, 999),
            'held_on' => today(),
            'max_score' => '20.00',
        ];
    }

    /**
     * Open now for an hour, with a 30-minute time limit.
     */
    public function online(): static
    {
        return $this->state(fn (): array => [
            'is_online' => true,
            'opens_at' => now()->subMinute(),
            'closes_at' => now()->addHour(),
            'duration_minutes' => 30,
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['published_at' => now()]);
    }
}
