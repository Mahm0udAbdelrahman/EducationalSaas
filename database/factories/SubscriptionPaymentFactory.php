<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'amount' => '500.00',
            'months' => 1,
            'method' => PaymentMethod::VodafoneCash,
            'covers_from' => today(),
            'covers_until' => today()->addMonth(),
            'paid_at' => now(),
        ];
    }
}
