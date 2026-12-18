<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'title' => 'درس '.fake()->unique()->numberBetween(1, 999),
            'sort_order' => 0,
            'bunny_video_id' => fake()->uuid(),
            'video_status' => 'ready',
            'duration_seconds' => 1800,
            'is_free_preview' => false,
        ];
    }
}
