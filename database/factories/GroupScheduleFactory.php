<?php

namespace Database\Factories;

use App\Enums\Weekday;
use App\Models\GroupSchedule;
use App\Models\Room;
use App\Models\StudyGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GroupSchedule>
 */
class GroupScheduleFactory extends Factory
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
            'room_id' => Room::factory(),
            'day_of_week' => Weekday::Saturday,
            'starts_at' => '16:00:00',
            'ends_at' => '18:00:00',
        ];
    }
}
