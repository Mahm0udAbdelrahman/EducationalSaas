<?php

namespace Database\Factories;

use App\Enums\WalletTransactionType;
use App\Models\Student;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'amount' => '100.00',
            'type' => WalletTransactionType::Deposit,
            'description' => 'إيداع',
        ];
    }
}
