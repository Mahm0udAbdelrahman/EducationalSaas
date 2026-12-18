<?php

namespace Database\Factories;

use App\Enums\GuardianMessageStatus;
use App\Enums\GuardianMessageType;
use App\Models\Guardian;
use App\Models\GuardianMessage;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuardianMessage>
 */
class GuardianMessageFactory extends Factory
{
    public function definition(): array
    {
        $parameters = [fake()->name(), '300.00', 'سنتر المستقبل'];

        return [
            'student_id' => Student::factory(),
            'guardian_id' => Guardian::factory(),
            'type' => GuardianMessageType::PaymentReminder,
            'phone' => '2010'.fake()->numerify('########'),
            'parameters' => $parameters,
            'body' => GuardianMessageType::PaymentReminder->render($parameters),
            'status' => GuardianMessageStatus::Sent,
            'provider_message_id' => 'wamid.'.fake()->uuid(),
            'sent_at' => now(),
        ];
    }

    public function failed(string $error = 'Recipient phone number not in allowed list'): static
    {
        return $this->state(['status' => GuardianMessageStatus::Failed, 'error' => $error, 'provider_message_id' => null, 'sent_at' => null]);
    }
}
