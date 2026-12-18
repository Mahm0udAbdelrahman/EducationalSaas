<?php

namespace App\Console\Commands;

use App\Actions\Subscriptions\SuspendExpiredTenants;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('subscriptions:suspend-expired')]
#[Description('Suspend platforms whose trial or paid period ended before the grace period')]
class SuspendExpiredSubscriptions extends Command
{
    public function handle(SuspendExpiredTenants $suspendExpiredTenants): int
    {
        $suspended = $suspendExpiredTenants->handle();

        $this->components->info(count($suspended).' platforms suspended'.($suspended === [] ? '' : ': '.implode(', ', $suspended)));

        return self::SUCCESS;
    }
}
