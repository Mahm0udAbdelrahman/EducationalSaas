<?php

namespace App\Actions\Subscriptions;

use App\Enums\PaymentMethod;
use App\Enums\TenantStatus;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Records money a platform paid and extends its subscription by the months bought. A renewal paid early
 * adds to the current period; one paid late starts today. A platform suspended for not paying is reopened.
 */
class RecordSubscriptionPayment
{
    public function handle(
        Tenant $tenant,
        Plan $plan,
        int $months,
        string $amount,
        PaymentMethod $method,
        ?string $reference = null,
        ?Admin $recordedBy = null,
        ?string $notes = null,
    ): SubscriptionPayment {
        return DB::connection($tenant->getConnectionName())->transaction(function () use ($tenant, $plan, $months, $amount, $method, $reference, $recordedBy, $notes): SubscriptionPayment {
            $coversFrom = $this->periodStart($tenant);
            $coversUntil = $coversFrom->copy()->addMonthsNoOverflow($months);

            $payment = $tenant->subscriptionPayments()->create([
                'plan_id' => $plan->getKey(),
                'amount' => $amount,
                'months' => $months,
                'method' => $method,
                'reference' => $reference,
                'covers_from' => $coversFrom,
                'covers_until' => $coversUntil,
                'recorded_by' => $recordedBy?->getKey(),
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            $tenant->update([
                'plan_id' => $plan->getKey(),
                'subscription_ends_at' => $coversUntil->endOfDay(),
                'status' => TenantStatus::Active,
            ]);

            return $payment;
        });
    }

    /**
     * Paid periods continue from the end of the current one, never from inside a free trial.
     */
    private function periodStart(Tenant $tenant): Carbon
    {
        $currentEnd = $tenant->subscription_ends_at;

        return $currentEnd !== null && $currentEnd->isFuture()
            ? $currentEnd->copy()->addDay()->startOfDay()
            : today();
    }
}
