<?php

use App\Enums\TenantStatus;
use App\Enums\UserRole;
use App\Filament\Admin\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Admin\Resources\Tenants\Pages\EditTenant;
use App\Filament\Admin\Resources\Tenants\Pages\ListTenants;
use App\Models\Admin;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('redirects guests to the admin login page', function (): void {
    $this->get('http://localhost/admin')->assertRedirect('http://localhost/admin/login');
});

it('is not served on tenant domains', function (): void {
    Tenant::factory()->create(['id' => 'mostkbal'])->domains()->create(['domain' => 'mostkbal.test']);

    $this->get('http://mostkbal.test/admin')->assertNotFound();
});

it('lists tenants for a platform admin', function (): void {
    $tenants = Tenant::factory()->count(2)->create();

    $this->actingAs(Admin::factory()->create(), 'admin');

    livewire(ListTenants::class)->assertCanSeeTableRecords($tenants);
});

it('creates a tenant with its database, domains and owner account', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');

    livewire(CreateTenant::class)
        ->fillForm([
            'name' => 'سنتر المستقبل',
            'id' => 'mostkbal',
            'type' => 'center',
            'domains' => ['mostkbal.com'],
            'owner_name' => 'صاحب السنتر',
            'owner_phone' => '01112345678',
            'owner_email' => 'owner@mostkbal.com',
            'owner_password' => 'secret-password',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $tenant = Tenant::query()->with('domains')->findOrFail('mostkbal');

    expect($tenant->domains->pluck('domain')->all())->toBe(['mostkbal.com']);

    $tenant->run(function (): void {
        expect(User::query()->sole())
            ->phone->toBe('01112345678')
            ->role->toBe(UserRole::Owner);
    });
});

it('validates the new tenant before provisioning anything', function (): void {
    $this->actingAs(Admin::factory()->create(), 'admin');

    livewire(CreateTenant::class)
        ->fillForm([
            'name' => 'Center',
            'id' => 'Bad Id',
            'type' => 'center',
            'domains' => ['localhost'],
            'owner_name' => 'Owner',
            'owner_phone' => '0123',
            'owner_password' => 'secret-password',
        ])
        ->call('create')
        ->assertHasFormErrors(['id', 'domains.0', 'owner_phone']);

    expect(Tenant::query()->count())->toBe(0);
});

it('suspends a tenant', function (): void {
    $tenant = Tenant::factory()->create();

    $this->actingAs(Admin::factory()->create(), 'admin');

    livewire(EditTenant::class, ['record' => $tenant->getKey()])
        ->fillForm(['status' => TenantStatus::Suspended->value])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($tenant->refresh()->status)->toBe(TenantStatus::Suspended);
});
