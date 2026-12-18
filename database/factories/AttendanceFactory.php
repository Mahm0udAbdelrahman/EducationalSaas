<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'class_session_id' => ClassSession::factory(),
            'student_id' => Student::factory(),
            'status' => AttendanceStatus::Present,
            'checked_in_at' => now(),
        ];
    }

    public function status(AttendanceStatus $status): static
    {
        return $this->state(fn (): array => [
            'status' => $status,
            'checked_in_at' => $status->attended() ? now() : null,
        ]);
    }
}
