<?php

use App\Actions\Groups\TransferStudent;
use App\Enums\BillingCycle;
use App\Enums\Permission;
use App\Enums\TenantType;
use App\Enums\Weekday;
use App\Exceptions\GroupIsFull;
use App\Filament\Dashboard\Resources\StudyGroups\Pages\CreateStudyGroup;
use App\Filament\Dashboard\Resources\StudyGroups\Pages\EditStudyGroup;
use App\Filament\Dashboard\Resources\StudyGroups\RelationManagers\StudentsRelationManager;
use App\Models\GroupSchedule;
use App\Models\Room;
use App\Models\Stage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\User;
use Filament\Actions\Testing\TestAction;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    $this->owner = User::factory()->owner()->create();
    $this->teacher = User::factory()->teacher()->create();
    $this->subject = Subject::factory()->create();
    $this->stage = Stage::factory()->create();
    $this->room = Room::factory()->create();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function groupFormData(array $overrides = []): array
{
    return [
        'name' => 'فيزياء 3 ث',
        'teacher_id' => test()->teacher->id,
        'subject_id' => test()->subject->id,
        'stage_id' => test()->stage->id,
        'capacity' => 40,
        'billing_cycle' => BillingCycle::Monthly->value,
        'price' => 250,
        'center_share_percentage' => 30,
        'schedules' => [
            ['day_of_week' => Weekday::Saturday->value, 'starts_at' => '16:00', 'ends_at' => '18:00', 'room_id' => test()->room->id],
        ],
        ...$overrides,
    ];
}

it('creates a group with its weekly schedule', function (): void {
    $this->actingAs($this->owner);

    livewire(CreateStudyGroup::class)
        ->fillForm(groupFormData())
        ->call('create')
        ->assertHasNoFormErrors();

    $group = StudyGroup::query()->with('schedules')->sole();

    expect($group)
        ->teacher_id->toBe($this->teacher->id)
        ->center_share_percentage->toBe(30)
        ->and($group->schedules->sole())
        ->day_of_week->toBe(Weekday::Saturday)
        ->starts_at->toBe('16:00:00')
        ->room_id->toBe($this->room->id);
});

it('refuses a schedule that double-books a room', function (): void {
    GroupSchedule::factory()->for($this->room)->create(['day_of_week' => Weekday::Saturday, 'starts_at' => '17:00', 'ends_at' => '19:00']);

    $this->actingAs($this->owner);

    livewire(CreateStudyGroup::class)
        ->fillForm(groupFormData())
        ->call('create')
        ->assertHasFormErrors(['schedules']);

    expect(StudyGroup::query()->count())->toBe(1);
});

it('only accepts a teacher as the group teacher', function (): void {
    $student = Student::factory()->create();

    $this->actingAs($this->owner);

    livewire(CreateStudyGroup::class)
        ->fillForm(groupFormData(['teacher_id' => $student->id]))
        ->call('create')
        ->assertHasFormErrors(['teacher_id']);
});

it('lets an independent teacher teach their own groups', function (): void {
    tenancy()->tenant->update(['type' => TenantType::Teacher]);

    expect(User::query()->teachers()->pluck('id')->all())
        ->toEqualCanonicalizing([$this->owner->id, $this->teacher->id]);

    tenancy()->tenant->update(['type' => TenantType::Center]);

    expect(User::query()->teachers()->pluck('id')->all())->toBe([$this->teacher->id]);
});

it('enrolls a student in a group', function (): void {
    $group = StudyGroup::factory()->create();
    $student = Student::factory()->withProfile()->create();

    $this->actingAs($this->owner);

    livewire(StudentsRelationManager::class, ['ownerRecord' => $group, 'pageClass' => EditStudyGroup::class])
        ->callAction(TestAction::make('enroll')->table(), ['student_id' => $student->id, 'enrolled_at' => '2026-12-01'])
        ->assertHasNoFormErrors();

    expect($group->students()->sole()->pivot->enrolled_at->toDateString())->toBe('2026-12-01');
});

it('refuses to enroll a student in a full group', function (): void {
    $group = StudyGroup::factory()->withCapacity(1)->create(['name' => 'Physics']);
    $group->students()->attach(Student::factory()->create(), ['enrolled_at' => now()]);
    $newcomer = Student::factory()->create();

    $this->actingAs($this->owner);

    livewire(StudentsRelationManager::class, ['ownerRecord' => $group, 'pageClass' => EditStudyGroup::class])
        ->callAction(TestAction::make('enroll')->table(), ['student_id' => $newcomer->id, 'enrolled_at' => '2026-12-01'])
        ->assertNotified('مجموعة Physics مكتملة.');

    expect($group->students()->count())->toBe(1);
});

it('only offers students who are not enrolled yet', function (): void {
    $group = StudyGroup::factory()->create();
    $enrolled = Student::factory()->create();
    $group->students()->attach($enrolled, ['enrolled_at' => now()]);

    $this->actingAs($this->owner);

    livewire(StudentsRelationManager::class, ['ownerRecord' => $group, 'pageClass' => EditStudyGroup::class])
        ->callAction(TestAction::make('enroll')->table(), ['student_id' => $enrolled->id, 'enrolled_at' => '2026-12-01'])
        ->assertHasFormErrors(['student_id' => 'in']);
});

it('transfers a student to another group', function (): void {
    $from = StudyGroup::factory()->create();
    $to = StudyGroup::factory()->create();
    $student = Student::factory()->create();
    $from->students()->attach($student, ['enrolled_at' => '2026-10-01']);

    $this->actingAs($this->owner);

    livewire(StudentsRelationManager::class, ['ownerRecord' => $from, 'pageClass' => EditStudyGroup::class])
        ->callAction(TestAction::make('transfer')->table($student), ['study_group_id' => $to->id])
        ->assertHasNoFormErrors()
        ->assertNotified('اتنقل الطالب.');

    expect($from->students()->exists())->toBeFalse()
        ->and($to->students()->sole()->pivot->enrolled_at->isToday())->toBeTrue();
});

it('does not offer a full group as a transfer target', function (): void {
    $from = StudyGroup::factory()->create();
    $full = StudyGroup::factory()->withCapacity(1)->create();
    $full->students()->attach(Student::factory()->create(), ['enrolled_at' => now()]);
    $student = Student::factory()->create();
    $from->students()->attach($student, ['enrolled_at' => now()]);

    $this->actingAs($this->owner);

    livewire(StudentsRelationManager::class, ['ownerRecord' => $from, 'pageClass' => EditStudyGroup::class])
        ->callAction(TestAction::make('transfer')->table($student), ['study_group_id' => $full->id])
        ->assertHasFormErrors(['study_group_id']);

    expect($from->students()->whereKey($student)->exists())->toBeTrue();
});

it('keeps the student in their group when the target is full', function (): void {
    $from = StudyGroup::factory()->create();
    $to = StudyGroup::factory()->withCapacity(1)->create();
    $to->students()->attach(Student::factory()->create(), ['enrolled_at' => now()]);
    $student = Student::factory()->create();
    $from->students()->attach($student, ['enrolled_at' => now()]);

    expect(fn () => app(TransferStudent::class)->handle($student, $from, $to))->toThrow(GroupIsFull::class);

    expect($from->students()->whereKey($student)->exists())->toBeTrue()
        ->and($to->students()->whereKey($student)->exists())->toBeFalse();
});

it('does not delete a group that has students', function (): void {
    $group = StudyGroup::factory()->create();

    expect($this->owner->can('delete', $group))->toBeTrue();

    $group->students()->attach(Student::factory()->create(), ['enrolled_at' => now()]);

    expect($this->owner->can('delete', $group))->toBeFalse();
});

it('hides enrollments from staff who cannot manage the group', function (): void {
    $group = StudyGroup::factory()->create();
    $assistant = User::factory()->assistant()->withPermissions(Permission::ManageStudents)->create();

    expect(StudentsRelationManager::canViewForRecord($group->setRelations([]), EditStudyGroup::class))->toBeFalse();

    $this->actingAs($assistant);

    expect(StudentsRelationManager::canViewForRecord($group, EditStudyGroup::class))->toBeFalse();
});
