<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionState;
use App\Enums\TenantStatus;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;

/**
 * Suspends every platform whose trial or paid period ended longer ago than the grace period.
 */
class SuspendExpiredTenants
{
    /**
     * @return list<string> Identifiers of the platforms suspended.
     */
    public function handle(): array
    {
        $graceStart = now()->subDays(config('subscriptions.grace_days'));

        return Tenant::query()
            ->where('status', TenantStatus::Active)
            ->where(fn (Builder $query) => $query->whereNotNull('trial_ends_at')->orWhereNotNull('subscription_ends_at'))
            ->where(fn (Builder $query) => $query->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<', $graceStart))
            ->where(fn (Builder $query) => $query->whereNull('subscription_ends_at')->orWhere('subscription_ends_at', '<', $graceStart))
            ->get()
            ->filter(fn (Tenant $tenant): bool => $tenant->subscriptionState() === SubscriptionState::Expired)
            ->each(fn (Tenant $tenant) => $tenant->update(['status' => TenantStatus::Suspended]))
            ->map(fn (Tenant $tenant): string => $tenant->getTenantKey())
            ->values()
            ->all();
    }
}
