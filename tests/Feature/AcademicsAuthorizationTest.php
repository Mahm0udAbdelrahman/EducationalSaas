<?php

use App\Enums\Permission;
use App\Models\Guardian;
use App\Models\Room;
use App\Models\Stage;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\Subject;
use App\Models\User;

beforeEach(function (): void {
    enterTenant();
});

it('grants each model only to staff holding its permission', function (string $model, Permission $permission): void {
    $record = $model::factory()->create();
    $granted = User::factory()->assistant()->withPermissions($permission)->create();
    $otherPermissions = array_values(array_filter(Permission::cases(), fn (Permission $case): bool => $case !== $permission));
    $denied = User::factory()->assistant()->withPermissions(...$otherPermissions)->create();

    foreach (['viewAny', 'create'] as $ability) {
        expect($granted->can($ability, $model))->toBeTrue()
            ->and($denied->can($ability, $model))->toBeFalse();
    }

    foreach (['update', 'delete'] as $ability) {
        expect($granted->can($ability, $record))->toBeTrue()
            ->and($denied->can($ability, $record))->toBeFalse();
    }
})->with([
    'stages' => [Stage::class, Permission::ManageAcademics],
    'subjects' => [Subject::class, Permission::ManageAcademics],
    'rooms' => [Room::class, Permission::ManageAcademics],
    'groups' => [StudyGroup::class, Permission::ManageGroups],
    'students' => [Student::class, Permission::ManageStudents],
    'guardians' => [Guardian::class, Permission::ManageStudents],
]);

it('refuses the groups page to staff without the groups permission', function (): void {
    $assistant = User::factory()->assistant()->withPermissions(Permission::ManageStudents)->create();

    $this->actingAs($assistant)->get('http://mostkbal.test/dashboard/groups')->assertForbidden();
});

it('protects records that groups depend on from deletion', function (): void {
    $owner = User::factory()->owner()->create();
    $group = StudyGroup::factory()->create();

    expect($owner->can('delete', $group->stage))->toBeFalse()
        ->and($owner->can('delete', $group->subject))->toBeFalse()
        ->and($owner->can('delete', $group->teacher))->toBeFalse()
        ->and($owner->can('delete', Stage::factory()->create()))->toBeTrue();
});
