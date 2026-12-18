<?php

use App\Filament\Dashboard\Pages\Auth\Login;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create(['id' => 'mostkbal']);
    $this->tenant->domains()->create(['domain' => 'mostkbal.test']);

    Filament::setCurrentPanel('dashboard');
});

it('redirects guests to the tenant login page', function (): void {
    $this->get('http://mostkbal.test/dashboard')->assertRedirect('http://mostkbal.test/dashboard/login');
});

it('is not served on central domains', function (): void {
    $this->get('http://localhost/dashboard')->assertNotFound();
});

it('lets staff sign in with their mobile number or email', function (string $identifier): void {
    tenancy()->initialize($this->tenant);

    User::factory()->owner()->create(['phone' => '01012345678', 'email' => 'owner@mostkbal.test']);

    livewire(Login::class)
        ->fillForm(['login' => $identifier, 'password' => 'password'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $this->assertAuthenticated();
})->with([
    'mobile number' => '01012345678',
    'email' => 'owner@mostkbal.test',
]);

it('rejects wrong credentials', function (): void {
    tenancy()->initialize($this->tenant);

    User::factory()->owner()->create(['phone' => '01012345678']);

    livewire(Login::class)
        ->fillForm(['login' => '01012345678', 'password' => 'wrong-password'])
        ->call('authenticate')
        ->assertHasFormErrors(['login']);

    $this->assertGuest();
});

it('does not let an account from another tenant sign in', function (): void {
    $otherTenant = Tenant::factory()->create(['id' => 'other_center']);
    $otherTenant->run(fn () => User::factory()->owner()->create(['phone' => '01099999999']));

    tenancy()->initialize($this->tenant);

    livewire(Login::class)
        ->fillForm(['login' => '01099999999', 'password' => 'password'])
        ->call('authenticate')
        ->assertHasFormErrors(['login']);

    $this->assertGuest();
});

it('opens the dashboard for staff', function (): void {
    $owner = $this->tenant->run(fn () => User::factory()->owner()->create());

    $this->actingAs($owner)->get('http://mostkbal.test/dashboard')->assertOk()->assertSee($this->tenant->name);
});

it('keeps students and guardians out of the dashboard', function (string $role): void {
    $user = $this->tenant->run(fn () => User::factory()->state(['role' => $role])->create());

    $this->actingAs($user)->get('http://mostkbal.test/dashboard')->assertForbidden();
})->with(['student', 'guardian']);
