<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'receipt_number' => fake()->unique()->numberBetween(1, 1_000_000),
            'student_id' => Student::factory(),
            'amount' => '300.00',
            'method' => PaymentMethod::Cash,
            'paid_at' => now(),
        ];
    }
}
