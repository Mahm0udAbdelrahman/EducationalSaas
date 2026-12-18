<?php

use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * @return array<string, mixed>
 */
function validTenantArguments(): array
{
    return [
        'id' => 'mostkbal',
        'name' => 'سنتر المستقبل',
        'domains' => ['mostkbal.com', 'mostkbal.localhost'],
        '--type' => 'center',
        '--owner-name' => 'صاحب السنتر',
        '--owner-phone' => '01012345678',
        '--owner-email' => 'owner@mostkbal.com',
        '--owner-password' => 'secret-password',
    ];
}

it('creates an active tenant with its domains and owner', function (): void {
    $this->artisan('tenants:create', validTenantArguments())->assertSuccessful();

    $tenant = Tenant::query()->with('domains')->findOrFail('mostkbal');

    expect($tenant->name)->toBe('سنتر المستقبل')
        ->and($tenant->type)->toBe(TenantType::Center)
        ->and($tenant->status)->toBe(TenantStatus::Active)
        ->and($tenant->domains->pluck('domain')->all())->toEqualCanonicalizing(['mostkbal.com', 'mostkbal.localhost']);

    $tenant->run(function (): void {
        $owner = User::query()->sole();

        expect($owner->phone)->toBe('01012345678')
            ->and($owner->role)->toBe(UserRole::Owner)
            ->and(Hash::check('secret-password', $owner->password))->toBeTrue();
    });
});

it('rejects invalid input without creating a tenant', function (array $overrides): void {
    $this->artisan('tenants:create', [...validTenantArguments(), ...$overrides])->assertFailed();

    expect(Tenant::query()->count())->toBe(0);
})->with([
    'id with dashes' => [['id' => 'bad-id']],
    'unknown type' => [['--type' => 'school']],
    'central domain' => [['domains' => ['localhost']]],
    'duplicated domain' => [['domains' => ['a.test', 'a.test']]],
    'invalid owner phone' => [['--owner-phone' => '12345']],
    'missing owner name' => [['--owner-name' => null]],
]);

it('rejects a domain that already belongs to another tenant', function (): void {
    Tenant::factory()->create(['id' => 'existing'])->domains()->create(['domain' => 'taken.test']);

    $this->artisan('tenants:create', [...validTenantArguments(), 'domains' => ['taken.test']])->assertFailed();

    expect(Tenant::query()->find('mostkbal'))->toBeNull();
});
