<?php

namespace App\Actions\Messaging;

use App\Enums\GuardianMessageType;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reminds the parents of every student who still owes money for a charge older than the reminder
 * interval, at most once per interval, so a parent is not messaged every day.
 */
class SendPaymentReminders
{
    public function __construct(private readonly NotifyGuardians $notifyGuardians) {}

    /**
     * @return int How many messages were queued.
     */
    public function handle(): int
    {
        /** @var Tenant $tenant */
        $tenant = tenancy()->tenant;
        $days = $tenant->paymentReminderDays();

        if ($days === 0 || ! $tenant->sendsGuardianAlert(GuardianMessageType::PaymentReminder)) {
            return 0;
        }

        $cutoff = now()->subDays($days);

        return Student::query()
            ->whereHas('charges', fn (Builder $query) => $query->outstanding()->where('created_at', '<=', $cutoff))
            ->whereDoesntHave('guardianMessages', fn (Builder $query) => $query
                ->where('type', GuardianMessageType::PaymentReminder)
                ->where('created_at', '>', $cutoff))
            ->get()
            ->sum(fn (Student $student): int => $this->notifyGuardians->paymentReminder($student));
    }
}
