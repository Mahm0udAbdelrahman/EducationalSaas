<?php

use App\Enums\GuardianRelationship;
use App\Enums\UserRole;
use App\Filament\Dashboard\Resources\Students\Pages\CreateStudent;
use App\Filament\Dashboard\Resources\Students\Pages\EditStudent;
use App\Filament\Dashboard\Resources\Students\RelationManagers\GuardiansRelationManager;
use App\Models\Guardian;
use App\Models\Stage;
use App\Models\Student;
use App\Models\User;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    $this->owner = User::factory()->owner()->create();
    $this->stage = Stage::factory()->create();
});

it('registers a student with a profile and a sequential code', function (): void {
    $this->actingAs($this->owner);

    foreach (['01011111111', '01022222222'] as $phone) {
        livewire(CreateStudent::class)
            ->fillForm([
                'name' => 'طالب',
                'phone' => $phone,
                'profile' => ['stage_id' => $this->stage->id, 'school' => 'مدرسة الأمل'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    $students = Student::query()->with('profile')->orderBy('id')->get();

    expect($students->pluck('role')->unique()->all())->toBe([UserRole::Student])
        ->and($students->pluck('profile.code')->all())->toBe(['1001', '1002'])
        ->and($students->first()->profile->stage_id)->toBe($this->stage->id);
});

it('requires a unique Egyptian mobile number and a stage', function (): void {
    User::factory()->teacher()->create(['phone' => '01033333333']);

    $this->actingAs($this->owner);

    livewire(CreateStudent::class)
        ->fillForm(['name' => 'طالب', 'phone' => '01033333333', 'profile' => ['stage_id' => null]])
        ->call('create')
        ->assertHasFormErrors(['phone' => 'unique', 'profile.stage_id' => 'required']);

    livewire(CreateStudent::class)
        ->fillForm(['name' => 'طالب', 'phone' => '12345', 'profile' => ['stage_id' => $this->stage->id]])
        ->call('create')
        ->assertHasFormErrors(['phone']);

    expect(Student::query()->count())->toBe(0);
});

it('adds a new guardian to a student', function (): void {
    $student = Student::factory()->withProfile()->create();

    $this->actingAs($this->owner);

    livewire(GuardiansRelationManager::class, ['ownerRecord' => $student, 'pageClass' => EditStudent::class])
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'name' => 'والد الطالب',
            'phone' => '01144444444',
            'relationship' => GuardianRelationship::Father->value,
        ])
        ->assertHasNoFormErrors();

    $guardian = $student->guardians()->sole();

    expect($guardian->role)->toBe(UserRole::Guardian)
        ->and($guardian->pivot->relationship)->toBe('father');
});

it('links siblings to the same guardian', function (): void {
    $guardian = Guardian::factory()->create();
    $firstChild = Student::factory()->create();
    $firstChild->guardians()->attach($guardian, ['relationship' => 'mother']);
    $secondChild = Student::factory()->withProfile()->create();

    $this->actingAs($this->owner);

    livewire(GuardiansRelationManager::class, ['ownerRecord' => $secondChild, 'pageClass' => EditStudent::class])
        ->callAction(TestAction::make(AttachAction::class)->table(), [
            'recordId' => $guardian->id,
            'relationship' => GuardianRelationship::Mother->value,
        ])
        ->assertHasNoFormErrors();

    expect($guardian->students()->pluck('users.id')->all())->toEqualCanonicalizing([$firstChild->id, $secondChild->id]);
});

it('keeps students and guardians apart from staff', function (): void {
    $student = Student::factory()->create();
    $guardian = Guardian::factory()->create();

    expect(Student::query()->pluck('id')->all())->toBe([$student->id])
        ->and(Guardian::query()->pluck('id')->all())->toBe([$guardian->id])
        ->and(User::query()->staff()->pluck('id')->all())->toBe([$this->owner->id]);
});
