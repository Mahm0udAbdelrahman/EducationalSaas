<?php

use App\Actions\Subscriptions\RecordSubscriptionPayment;
use App\Actions\Subscriptions\SuspendExpiredTenants;
use App\Actions\Tenants\CreateTenant;
use App\Data\NewTenant;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionState;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Exceptions\PlanLimitReached;
use App\Filament\Admin\Resources\Tenants\Pages\ListTenants;
use App\Models\Admin;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-12-14 10:00'));
});

it('starts new platforms on a 14-day free trial', function (): void {
    $tenant = app(CreateTenant::class)->handle(new NewTenant(
        id: 'trial_center', name: 'سنتر التجربة', type: TenantType::Center, domains: ['trial.test'],
        ownerName: 'صاحب السنتر', ownerPhone: '01000000009', ownerEmail: null, ownerPassword: 'password',
    ));

    expect($tenant->trial_ends_at->toDateString())->toBe('2026-12-28')
        ->and($tenant->subscriptionState())->toBe(SubscriptionState::Trial);
});

it('moves from trial to grace to expired, and suspends only expired platforms', function (): void {
    $trial = Tenant::factory()->create(['trial_ends_at' => now()->addDays(2)]);
    $grace = Tenant::factory()->create(['trial_ends_at' => now()->subDay()]);
    $expired = Tenant::factory()->create(['subscription_ends_at' => now()->subDays(4)]);
    $complimentary = Tenant::factory()->create();

    expect([$trial, $grace, $expired, $complimentary])
        ->sequence(
            fn ($tenant) => $tenant->subscriptionState()->toBe(SubscriptionState::Trial),
            fn ($tenant) => $tenant->subscriptionState()->toBe(SubscriptionState::Grace),
            fn ($tenant) => $tenant->subscriptionState()->toBe(SubscriptionState::Expired),
            fn ($tenant) => $tenant->subscriptionState()->toBe(SubscriptionState::Complimentary),
        );

    expect(app(SuspendExpiredTenants::class)->handle())->toBe([$expired->id])
        ->and($expired->refresh()->status)->toBe(TenantStatus::Suspended)
        ->and($grace->refresh()->status)->toBe(TenantStatus::Active);
});

it('extends an early renewal from the end of the current period and reopens a suspended platform', function (): void {
    $plan = Plan::factory()->create();
    $subscribed = Tenant::factory()->create(['subscription_ends_at' => Carbon::parse('2026-12-31 23:59:59')]);
    $suspended = Tenant::factory()->suspended()->create(['subscription_ends_at' => now()->subMonth()]);

    $renewal = app(RecordSubscriptionPayment::class)->handle($subscribed, $plan, 3, '1500', PaymentMethod::InstaPay);
    app(RecordSubscriptionPayment::class)->handle($suspended, $plan, 1, '500', PaymentMethod::Cash);

    expect($renewal->covers_from->toDateString())->toBe('2027-01-01')
        ->and($subscribed->refresh()->subscription_ends_at->toDateString())->toBe('2027-04-01')
        ->and($subscribed->plan_id)->toBe($plan->id)
        ->and($suspended->refresh())
        ->status->toBe(TenantStatus::Active)
        ->subscription_ends_at->toDateString()->toBe('2027-01-14');
});

it('records a payment from the admin panel', function (): void {
    $plan = Plan::factory()->create(['monthly_price' => 750]);
    $tenant = Tenant::factory()->create(['trial_ends_at' => now()->addDay()]);
    $admin = Admin::factory()->create();
    Filament::setCurrentPanel('admin');

    $this->actingAs($admin, 'admin');

    livewire(ListTenants::class)
        ->callAction(TestAction::make('recordSubscriptionPayment')->table($tenant), [
            'plan_id' => $plan->id,
            'months' => 2,
            'method' => PaymentMethod::VodafoneCash->value,
            'reference' => 'VC-123',
        ])
        ->assertHasNoFormErrors();

    expect($tenant->subscriptionPayments()->sole())
        ->amount->toBe('1500.00')
        ->recorded_by->toBe($admin->id)
        ->and($tenant->refresh()->subscriptionState())->toBe(SubscriptionState::Active);
});

it('keeps a platform within its plan\'s student and staff limits', function (): void {
    enterTenant(['plan_id' => Plan::factory()->limitedTo(students: 2, staff: 1)->create()->id]);
    User::factory()->owner()->create();
    Student::factory()->count(2)->create();
    User::factory()->teacher()->create();

    expect(fn () => Student::factory()->create())->toThrow(PlanLimitReached::class)
        ->and(fn () => User::factory()->teacher()->create())->toThrow(PlanLimitReached::class)
        ->and(Student::query()->count())->toBe(2);
});

it('warns the owner on the dashboard when the trial is about to end', function (): void {
    enterTenant(['trial_ends_at' => now()->addDays(3)]);

    $this->actingAs(User::factory()->owner()->create())
        ->get('http://mostkbal.test/dashboard')
        ->assertOk()
        ->assertSee('التجربة المجانية هتخلص بعد 3 يوم');
});
