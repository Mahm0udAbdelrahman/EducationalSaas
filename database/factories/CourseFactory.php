<?php

namespace Database\Factories;

use App\Models\Course;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => 'كورس '.fake()->unique()->numberBetween(1, 999),
            'description' => null,
            'stage_id' => null,
            'teacher_id' => null,
            'price' => '200.00',
            'access_days' => null,
            'is_published' => true,
        ];
    }
}
