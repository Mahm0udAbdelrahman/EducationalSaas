<?php

namespace App\Console\Commands;

use App\Actions\Finance\GenerateMonthlyCharges as GenerateMonthlyChargesAction;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

#[Signature('finance:generate-monthly-charges
    {--month= : The month to bill as YYYY-MM (defaults to the current month)}')]
#[Description('Bill the monthly groups of every active platform; safe to run daily, as students are billed once per month')]
class GenerateMonthlyCharges extends Command
{
    public function handle(GenerateMonthlyChargesAction $generateMonthlyCharges): int
    {
        $month = $this->option('month') !== null
            ? Carbon::createFromFormat('Y-m', $this->option('month'))->startOfMonth()
            : today()->startOfMonth();

        Tenant::query()
            ->where('status', TenantStatus::Active)
            ->each(function (Tenant $tenant) use ($generateMonthlyCharges, $month): void {
                $created = $tenant->run(fn (): int => $generateMonthlyCharges->handle($month));

                $this->components->info("{$tenant->id}: {$created} new charges for {$month->format('Y-m')}");
            });

        return self::SUCCESS;
    }
}
