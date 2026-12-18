<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Student;
use App\Models\StudentProfile;

/**
 * Students sign in later through the student portal, so they start without a password.
 *
 * @extends UserFactory<Student>
 */
class StudentFactory extends UserFactory
{
    protected $model = Student::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ...parent::definition(),
            'role' => UserRole::Student,
            'password' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function withProfile(array $attributes = []): static
    {
        return $this->has(StudentProfile::factory()->state($attributes), 'profile');
    }
}
