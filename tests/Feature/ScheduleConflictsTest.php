<?php

use App\Actions\Groups\FindScheduleConflicts;
use App\Data\ScheduleSlot;
use App\Enums\Weekday;
use App\Models\GroupSchedule;
use App\Models\Room;
use App\Models\StudyGroup;
use App\Models\User;

beforeEach(function (): void {
    enterTenant();

    $this->room = Room::factory()->create(['name' => 'قاعة 1']);
    $this->teacher = User::factory()->teacher()->create();

    $this->bookedGroup = StudyGroup::factory()->for($this->teacher, 'teacher')->create(['name' => 'Physics']);
    GroupSchedule::factory()->for($this->bookedGroup)->for($this->room)->create([
        'day_of_week' => Weekday::Saturday,
        'starts_at' => '16:00',
        'ends_at' => '18:00',
    ]);
});

function slot(string $startsAt, string $endsAt, ?int $roomId = null, Weekday $day = Weekday::Saturday): ScheduleSlot
{
    return ScheduleSlot::fromFormItem(['day_of_week' => $day, 'starts_at' => $startsAt, 'ends_at' => $endsAt, 'room_id' => $roomId]);
}

it('accepts a slot that only touches a booked one or falls on another day', function (ScheduleSlot $candidate): void {
    $conflicts = app(FindScheduleConflicts::class)->handle([$candidate], $this->teacher->id);

    expect($conflicts)->toBeEmpty();
})->with([
    'ends when the booking starts' => fn () => slot('14:00', '16:00', $this->room->id),
    'starts when the booking ends' => fn () => slot('18:00', '20:00', $this->room->id),
    'same time on another day' => fn () => slot('16:00', '18:00', $this->room->id, Weekday::Sunday),
]);

it('reports a room that is already booked', function (): void {
    $otherTeacher = User::factory()->teacher()->create();

    $conflicts = app(FindScheduleConflicts::class)->handle([slot('17:00', '19:00', $this->room->id)], $otherTeacher->id);

    expect($conflicts)->toBe(['السبت 17:00–19:00: قاعة 1 محجوزة لمجموعة Physics.']);
});

it('reports a teacher who is already teaching in another room', function (): void {
    $otherRoom = Room::factory()->create();

    $conflicts = app(FindScheduleConflicts::class)->handle([slot('17:00', '19:00', $otherRoom->id)], $this->teacher->id);

    expect($conflicts)->toBe(['السبت 17:00–19:00: المدرس عنده مجموعة Physics في نفس الوقت.']);
});

it('reports slots of the same group that overlap each other', function (): void {
    $conflicts = app(FindScheduleConflicts::class)->handle([slot('10:00', '12:00'), slot('11:00', '13:00')], null);

    expect($conflicts)->toBe(['السبت 10:00–12:00 متداخل مع السبت 11:00–13:00 في نفس المجموعة.']);
});

it('reports a slot that ends before it starts', function (): void {
    $conflicts = app(FindScheduleConflicts::class)->handle([slot('12:00', '10:00')], null);

    expect($conflicts)->toBe(['السبت 12:00–10:00 ينتهي قبل ما يبدأ.']);
});

it('ignores the group being edited', function (): void {
    $conflicts = app(FindScheduleConflicts::class)->handle(
        [slot('16:00', '18:00', $this->room->id)],
        $this->teacher->id,
        ignoredGroupId: $this->bookedGroup->id,
    );

    expect($conflicts)->toBeEmpty();
});
