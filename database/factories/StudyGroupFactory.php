<?php

namespace Database\Factories;

use App\Enums\BillingCycle;
use App\Models\Stage;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudyGroup>
 */
class StudyGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'مجموعة '.fake()->unique()->numberBetween(1, 999),
            'teacher_id' => User::factory()->teacher(),
            'subject_id' => Subject::factory(),
            'stage_id' => Stage::factory(),
            'capacity' => null,
            'billing_cycle' => BillingCycle::Monthly,
            'price' => fake()->randomElement([150, 200, 250, 300]),
            'center_share_percentage' => 30,
            'is_active' => true,
        ];
    }

    public function withCapacity(int $capacity): static
    {
        return $this->state(fn (array $attributes): array => ['capacity' => $capacity]);
    }
}
