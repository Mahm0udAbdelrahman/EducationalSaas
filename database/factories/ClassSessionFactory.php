<?php

namespace Database\Factories;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\StudyGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ClassSession>
 */
class ClassSessionFactory extends Factory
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
            'date' => today(),
            'starts_at' => '16:00:00',
            'ends_at' => '18:00:00',
            'status' => SessionStatus::Scheduled,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (): array => [
            'status' => SessionStatus::Completed,
            'closed_at' => now(),
        ]);
    }
}
