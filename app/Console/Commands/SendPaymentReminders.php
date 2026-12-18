<?php

namespace App\Console\Commands;

use App\Actions\Messaging\SendPaymentReminders as SendPaymentRemindersAction;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('guardians:send-payment-reminders')]
#[Description('Remind parents of overdue payments on every active platform, at most once per reminder interval')]
class SendPaymentReminders extends Command
{
    public function handle(SendPaymentRemindersAction $sendPaymentReminders): int
    {
        Tenant::query()
            ->where('status', TenantStatus::Active)
            ->each(function (Tenant $tenant) use ($sendPaymentReminders): void {
                $queued = $tenant->run(fn (): int => $sendPaymentReminders->handle());

                $this->components->info("{$tenant->id}: {$queued} reminders queued");
            });

        return self::SUCCESS;
    }
}
