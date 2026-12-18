<?php

namespace Database\Factories;

use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\Student;
use App\Models\StudyGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charge>
 */
class ChargeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'study_group_id' => StudyGroup::factory(),
            'type' => ChargeType::Monthly,
            'period' => today()->startOfMonth(),
            'description' => fake()->sentence(3),
            'amount' => '300.00',
            'paid_amount' => '0.00',
            'center_share_percentage' => 30,
        ];
    }

    public function forMonth(string $period): static
    {
        return $this->state(fn (): array => ['period' => $period]);
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => ['paid_amount' => $attributes['amount']]);
    }
}
