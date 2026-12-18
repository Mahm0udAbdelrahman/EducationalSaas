<?php

namespace App\Actions\Tenants;

use App\Data\NewTenant;
use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;

class CreateTenant
{
    /**
     * Create a tenant, provision its database, attach its domains and create its owner account.
     * New platforms start on a free trial unless the platform owner grants them free access.
     *
     * Not wrapped in a transaction on purpose: MySQL commits implicitly on
     * CREATE DATABASE, so callers must validate the input before calling this.
     */
    public function handle(NewTenant $data): Tenant
    {
        $tenant = Tenant::create([
            'id' => $data->id,
            'name' => $data->name,
            'type' => $data->type,
            'status' => TenantStatus::Active,
            'plan_id' => $data->planId,
            'trial_ends_at' => $data->startsWithTrial ? now()->addDays(config('subscriptions.trial_days'))->endOfDay() : null,
        ]);

        $tenant->domains()->createMany(
            array_map(fn (string $domain): array => ['domain' => $domain], $data->domains),
        );

        $tenant->run(fn (): User => User::create([
            'name' => $data->ownerName,
            'phone' => $data->ownerPhone,
            'email' => $data->ownerEmail,
            'role' => UserRole::Owner,
            'password' => $data->ownerPassword,
        ]));

        return $tenant;
    }
}
