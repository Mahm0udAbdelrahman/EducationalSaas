<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'باقة '.fake()->unique()->numberBetween(1, 999),
            'monthly_price' => '500.00',
            'max_students' => null,
            'max_staff' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function limitedTo(?int $students = null, ?int $staff = null): static
    {
        return $this->state(fn (): array => ['max_students' => $students, 'max_staff' => $staff]);
    }
}
