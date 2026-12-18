<?php

use App\Enums\SubscriptionState;
use App\Enums\TenantType;
use App\Enums\UserRole;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;

beforeEach(function (): void {
    config(['signup.base_domain' => 'edusaas.test']);
    $this->plan = Plan::factory()->create(['name' => 'مدرس']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function signUp(array $overrides = []): array
{
    return [
        'name' => 'مستر أحمد للفيزياء',
        'type' => 'teacher',
        'subdomain' => 'mr-ahmed',
        'plan_id' => test()->plan->id,
        'owner_name' => 'أحمد محمود',
        'owner_phone' => '01012345678',
        'owner_email' => null,
        'owner_password' => 'secret-password',
        'owner_password_confirmation' => 'secret-password',
        'terms' => '1',
        ...$overrides,
    ];
}

it('creates a teacher\'s platform on its chosen subdomain with a free trial', function (): void {
    $this->post('http://localhost/register', signUp())
        ->assertRedirect('http://localhost/register/done');

    $tenant = Tenant::query()->with('domains')->findOrFail('mr_ahmed');

    expect($tenant)
        ->name->toBe('مستر أحمد للفيزياء')
        ->type->toBe(TenantType::Teacher)
        ->plan_id->toBe($this->plan->id)
        ->and($tenant->subscriptionState())->toBe(SubscriptionState::Trial)
        ->and($tenant->domains->pluck('domain')->all())->toBe(['mr-ahmed.edusaas.test']);

    $tenant->run(fn () => expect(User::query()->sole())->role->toBe(UserRole::Owner)->phone->toBe('01012345678'));

    $this->get('http://localhost/register/done')->assertOk()->assertSee('http://mr-ahmed.edusaas.test/dashboard/login');
});

it('refuses taken, reserved and malformed addresses', function (string $subdomain): void {
    Tenant::factory()->create(['id' => 'mostkbal'])->domains()->create(['domain' => 'mostkbal.edusaas.test']);

    $this->post('http://localhost/register', signUp(['subdomain' => $subdomain]))->assertSessionHasErrors('subdomain');

    expect(Tenant::query()->count())->toBe(1);
})->with(['taken' => 'mostkbal', 'reserved' => 'admin', 'malformed' => 'Mr_Ahmed!', 'too short' => 'ab']);

it('can be turned off', function (): void {
    config(['signup.enabled' => false]);

    $this->get('http://localhost/register')->assertNotFound();
});
