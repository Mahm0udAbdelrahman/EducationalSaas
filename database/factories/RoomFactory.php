<?php

namespace Database\Factories;

use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'قاعة '.fake()->unique()->numberBetween(1, 99),
            'capacity' => fake()->randomElement([30, 50, 80, 120]),
        ];
    }
}
