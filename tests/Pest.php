<?php

use App\Models\Tenant;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Create a tenant reachable on {id}.test, switch into its database and select the dashboard panel.
 *
 * Building a tenant database runs every tenant migration, which takes most of a minute on MySQL.
 * So the first call in a test process builds one shared database and later calls reuse it,
 * emptying its tables instead. TestCase::tearDown keeps that database between tests.
 *
 * @param  array<string, mixed>  $attributes
 */
function enterTenant(array $attributes = []): Tenant
{
    static $built = false;

    $database = config('tenancy.database.prefix').TestCase::SHARED_TENANT_DATABASE;
    $reuse = $built && DB::select('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?', [$database]) !== [];

    if (! $reuse) {
        DB::statement("DROP DATABASE IF EXISTS `{$database}`");
    }

    $tenant = Tenant::factory()->create([
        'id' => 'mostkbal',
        'tenancy_db_name' => $database,
        'tenancy_create_database' => ! $reuse,
        ...$attributes,
    ]);
    $tenant->domains()->create(['domain' => "{$tenant->id}.test"]);
    $built = true;

    tenancy()->initialize($tenant);
    Filament::setCurrentPanel('dashboard');

    if ($reuse) {
        emptyTenantTables();
    }

    return $tenant;
}

/**
 * Remove the previous test's rows from the shared tenant database, keeping its schema.
 */
function emptyTenantTables(): void
{
    $schema = Schema::connection('tenant');

    $schema->withoutForeignKeyConstraints(function () use ($schema): void {
        foreach ($schema->getTableListing($schema->getConnection()->getDatabaseName(), schemaQualified: false) as $table) {
            if ($table !== 'migrations') {
                DB::connection('tenant')->table($table)->delete();
            }
        }
    });
}
