<?php

use App\Enums\Permission;
use App\Filament\Dashboard\Pages\PlatformSettings;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    Storage::fake('branding');
    Storage::fake('livewire_tmp');

    $this->tenant = Tenant::factory()->create(['id' => 'mostkbal', 'name' => 'Old name']);
    $this->tenant->domains()->create(['domain' => 'mostkbal.test']);

    tenancy()->initialize($this->tenant);
    Filament::setCurrentPanel('dashboard');
});

it('updates the platform name, color, logo and late threshold', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    livewire(PlatformSettings::class)
        ->fillForm([
            'name' => 'سنتر المستقبل',
            'primary_color' => '#1d4ed8',
            'logo_path' => UploadedFile::fake()->image('logo.png'),
            'late_after_minutes' => 20,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified();

    $tenant = $this->tenant->refresh();

    expect($tenant->name)->toBe('سنتر المستقبل')
        ->and($tenant->primary_color)->toBe('#1d4ed8')
        ->and($tenant->lateAfterMinutes())->toBe(20)
        ->and($tenant->logo_path)->toStartWith('mostkbal/');

    Storage::disk('branding')->assertExists($tenant->logo_path);
});

it('rejects an invalid color', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    livewire(PlatformSettings::class)
        ->fillForm(['name' => 'Center', 'primary_color' => 'red'])
        ->call('save')
        ->assertHasFormErrors(['primary_color']);
});

it('is only available to staff with the settings permission', function (array $permissions, int $status): void {
    $assistant = User::factory()->assistant()->withPermissions(...$permissions)->create();

    $this->actingAs($assistant)->get('http://mostkbal.test/dashboard/platform-settings')->assertStatus($status);
})->with([
    'granted' => [[Permission::ManageSettings], 200],
    'not granted' => [[], 403],
]);

it('applies the tenant primary color to the dashboard', function (): void {
    $this->tenant->update(['primary_color' => '#1d4ed8']);
    $owner = User::factory()->owner()->create();

    tenancy()->end();

    $this->actingAs($owner)->get('http://mostkbal.test/dashboard')->assertOk();

    expect(FilamentColor::getColor('primary'))->toBe(Color::hex('#1d4ed8'));
});
