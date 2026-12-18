<?php

namespace Database\Factories;

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => Str::lower(Str::random(10)),
            'name' => fake()->company(),
            'type' => TenantType::Center,
            'status' => TenantStatus::Active,
        ];
    }

    public function teacher(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => TenantType::Teacher,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TenantStatus::Suspended,
        ]);
    }
}
