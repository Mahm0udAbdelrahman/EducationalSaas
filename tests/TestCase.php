<?php

namespace Tests;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Suffix of the tenant database that enterTenant() builds once per test process and reuses.
     */
    public const string SHARED_TENANT_DATABASE = 'shared';

    /**
     * Tenant databases live outside the test transaction, so drop them explicitly;
     * the shared one that enterTenant() reuses is kept for the next test.
     */
    protected function tearDown(): void
    {
        tenancy()->end();

        Tenant::query()->each(fn (Tenant $tenant) => str_ends_with($tenant->database()->getName(), self::SHARED_TENANT_DATABASE)
            ? Tenant::withoutEvents(fn () => $tenant->delete())
            : $tenant->delete());

        parent::tearDown();
    }
}
