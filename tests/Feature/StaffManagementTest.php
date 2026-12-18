<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Filament\Dashboard\Pages\Auth\EditProfile;
use App\Filament\Dashboard\Resources\Staff\Pages\CreateStaff;
use App\Filament\Dashboard\Resources\Staff\Pages\EditStaff;
use App\Filament\Dashboard\Resources\Staff\Pages\ListStaff;
use App\Models\Tenant;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    $this->tenant = Tenant::factory()->create(['id' => 'mostkbal']);
    $this->tenant->domains()->create(['domain' => 'mostkbal.test']);

    tenancy()->initialize($this->tenant);
    Filament::setCurrentPanel('dashboard');

    $this->owner = User::factory()->owner()->create();
});

it('lists staff without students or guardians', function (): void {
    $teacher = User::factory()->teacher()->create();
    $student = User::factory()->create();

    $this->actingAs($this->owner);

    livewire(ListStaff::class)
        ->assertCanSeeTableRecords([$this->owner, $teacher])
        ->assertCanNotSeeTableRecords([$student]);
});

it('lets the owner add an assistant with selected permissions', function (): void {
    $this->actingAs($this->owner);

    livewire(CreateStaff::class)
        ->fillForm([
            'name' => 'مساعد السنتر',
            'role' => UserRole::Assistant->value,
            'phone' => '01112345678',
            'password' => 'secret-password',
            'permissions' => [Permission::ManageSettings->value],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $assistant = User::query()->where('phone', '01112345678')->sole();

    expect($assistant->role)->toBe(UserRole::Assistant)
        ->and($assistant->hasPermission(Permission::ManageSettings))->toBeTrue()
        ->and($assistant->hasPermission(Permission::ManageStaff))->toBeFalse()
        ->and(Hash::check('secret-password', $assistant->password))->toBeTrue();
});

it('validates staff input', function (): void {
    User::factory()->teacher()->create(['phone' => '01011111111']);

    $this->actingAs($this->owner);

    livewire(CreateStaff::class)
        ->fillForm([
            'name' => 'Duplicate',
            'role' => UserRole::Owner->value,
            'phone' => '01011111111',
            'password' => 'secret-password',
        ])
        ->call('create')
        ->assertHasFormErrors(['role', 'phone' => 'unique']);
});

it('keeps the current password when the field is left empty', function (): void {
    $teacher = User::factory()->teacher()->create();
    $originalPassword = $teacher->password;

    $this->actingAs($this->owner);

    livewire(EditStaff::class, ['record' => $teacher->getKey()])
        ->fillForm(['name' => 'New name', 'password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($teacher->refresh())
        ->name->toBe('New name')
        ->password->toBe($originalPassword);
});

it('lets a teacher manage staff only when granted the permission', function (bool $granted): void {
    $teacher = User::factory()->teacher()
        ->withPermissions(...($granted ? [Permission::ManageStaff] : []))
        ->create();

    $response = $this->actingAs($teacher)->get('http://mostkbal.test/dashboard/staff');

    $granted ? $response->assertOk() : $response->assertForbidden();
})->with(['granted' => true, 'not granted' => false]);

it('protects the owner account from edits and deletion', function (): void {
    $manager = User::factory()->assistant()->withPermissions(Permission::ManageStaff)->create();

    expect($manager->can('update', $this->owner))->toBeFalse()
        ->and($manager->can('delete', $this->owner))->toBeFalse()
        ->and($this->owner->can('delete', $this->owner))->toBeFalse();
});

it('deletes a teacher', function (): void {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($this->owner);

    livewire(EditStaff::class, ['record' => $teacher->getKey()])
        ->callAction(DeleteAction::class);

    expect(User::query()->find($teacher->getKey()))->toBeNull();
});

it('lets staff update their own profile and mobile number', function (): void {
    $this->actingAs($this->owner);

    livewire(EditProfile::class)
        ->fillForm(['name' => 'Owner renamed', 'phone' => '01299999999'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->owner->refresh())
        ->name->toBe('Owner renamed')
        ->phone->toBe('01299999999');
});
