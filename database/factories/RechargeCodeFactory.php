<?php

namespace Database\Factories;

use App\Models\RechargeCode;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RechargeCode>
 */
class RechargeCodeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => Str::upper(Str::random(12)),
            'amount' => '100.00',
            'batch' => 'batch-1',
            'expires_at' => null,
        ];
    }
}
