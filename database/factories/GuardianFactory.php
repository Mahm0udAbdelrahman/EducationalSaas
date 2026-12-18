<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\Guardian;

/**
 * @extends UserFactory<Guardian>
 */
class GuardianFactory extends UserFactory
{
    protected $model = Guardian::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            ...parent::definition(),
            'role' => UserRole::Guardian,
            'password' => null,
        ];
    }
}
