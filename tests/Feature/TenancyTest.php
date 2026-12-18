<?php

use App\Enums\TenantType;
use App\Models\Tenant;
use App\Models\User;

it('creates a separate database for every tenant', function (): void {
    $center = Tenant::factory()->create(['id' => 'center_one']);
    $teacher = Tenant::factory()->teacher()->create(['id' => 'teacher_one']);

    $prefix = config('tenancy.database.prefix');

    expect($center->database()->getName())->toBe($prefix.'center_one')
        ->and($teacher->database()->getName())->toBe($prefix.'teacher_one')
        ->and($teacher->type)->toBe(TenantType::Teacher);

    $center->run(fn () => User::factory()->create(['email' => 'student@center.test']));

    $teacher->run(function (): void {
        expect(User::query()->where('email', 'student@center.test')->exists())->toBeFalse();
    });

    $center->run(function (): void {
        expect(User::query()->count())->toBe(1);
    });
});

it('serves each tenant on its own domain', function (): void {
    Tenant::factory()->create(['id' => 'mostkbal', 'name' => 'سنتر المستقبل'])
        ->domains()->create(['domain' => 'mostkbal.test']);

    Tenant::factory()->teacher()->create(['id' => 'mr_ahmed', 'name' => 'مستر أحمد'])
        ->domains()->create(['domain' => 'mr-ahmed.test']);

    $this->get('http://mostkbal.test/')
        ->assertOk()
        ->assertSee('سنتر المستقبل')
        ->assertDontSee('مستر أحمد');

    tenancy()->end();

    $this->get('http://mr-ahmed.test/')
        ->assertOk()
        ->assertSee('مستر أحمد')
        ->assertDontSee('سنتر المستقبل');
});

it('blocks requests to a suspended tenant', function (): void {
    Tenant::factory()->suspended()->create(['id' => 'suspended_center'])
        ->domains()->create(['domain' => 'suspended.test']);

    $this->get('http://suspended.test/')->assertForbidden();
});

it('does not resolve an unknown domain', function (): void {
    $this->get('http://unknown.test/')->assertNotFound();
});

it('serves the central site on central domains', function (): void {
    $this->get('http://localhost/')->assertOk();
});
