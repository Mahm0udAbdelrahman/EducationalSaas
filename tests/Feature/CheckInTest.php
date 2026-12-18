<?php

use App\Actions\Attendance\CheckInStudent;
use App\Data\CheckInResult;
use App\Enums\AttendanceStatus;
use App\Enums\CheckInOutcome;
use App\Enums\Permission;
use App\Enums\SessionStatus;
use App\Enums\Weekday;
use App\Filament\Dashboard\Pages\CheckIn;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\GroupSchedule;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Support\Carbon;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    $this->group = StudyGroup::factory()->create(['name' => 'Physics']);
    $this->schedule = GroupSchedule::factory()->for($this->group)->create([
        'day_of_week' => Weekday::Saturday,
        'starts_at' => '16:00',
        'ends_at' => '18:00',
    ]);
    $this->student = Student::factory()->withProfile()->create(['phone' => '01011111111']);
    $this->group->students()->attach($this->student, ['enrolled_at' => now()]);
});

function checkInAt(string $time, ?string $input = null): CheckInResult
{
    test()->travelTo(Carbon::parse("2026-12-12 {$time}"));

    return app(CheckInStudent::class)->handle($input ?? test()->student->profile->code);
}

it('decides on time or late from the grace period', function (string $time, int $lateAfterMinutes, CheckInOutcome $expected): void {
    tenancy()->tenant->update(['late_after_minutes' => $lateAfterMinutes]);

    $result = checkInAt($time);

    expect($result->outcome)->toBe($expected)
        ->and($result->attendance->status)->toBe($expected === CheckInOutcome::Late ? AttendanceStatus::Late : AttendanceStatus::Present)
        ->and($result->attendance->checked_in_at->format('H:i'))->toBe($time);
})->with([
    'as check-in opens' => ['15:00', 15, CheckInOutcome::OnTime],
    'at the end of the grace period' => ['16:15', 15, CheckInOutcome::OnTime],
    'just after the grace period' => ['16:16', 15, CheckInOutcome::Late],
    'within a longer grace period' => ['16:25', 30, CheckInOutcome::OnTime],
]);

it('creates the session from the weekly schedule on first check-in', function (): void {
    checkInAt('15:45');

    expect(ClassSession::query()->sole())
        ->group_schedule_id->toBe($this->schedule->id)
        ->date->toDateString()->toBe('2026-12-12');
});

it('finds no session outside its check-in window', function (string $time): void {
    expect(checkInAt($time)->outcome)->toBe(CheckInOutcome::NoSessionNow)
        ->and(Attendance::query()->exists())->toBeFalse();
})->with([
    'too early' => ['14:59'],
    'after it ended' => ['18:00'],
]);

it('finds no session on a day the group does not meet', function (): void {
    test()->travelTo(Carbon::parse('2026-12-13 16:00'));

    expect(app(CheckInStudent::class)->handle($this->student->profile->code)->outcome)->toBe(CheckInOutcome::NoSessionNow);
});

it('ignores a cancelled session', function (): void {
    ClassSession::factory()->for($this->group)->create([
        'group_schedule_id' => $this->schedule->id,
        'date' => '2026-12-12',
        'status' => SessionStatus::Cancelled,
    ]);

    expect(checkInAt('16:00')->outcome)->toBe(CheckInOutcome::NoSessionNow);
});

it('ignores the sessions of groups the student is not in', function (): void {
    $outsider = Student::factory()->withProfile()->create();

    expect(checkInAt('16:00', $outsider->profile->code)->outcome)->toBe(CheckInOutcome::NoSessionNow);
});

it('does not check a student in twice', function (): void {
    checkInAt('15:50');
    $second = checkInAt('16:30');

    expect($second->outcome)->toBe(CheckInOutcome::AlreadyCheckedIn)
        ->and($second->message())->toBe('سجّل حضوره قبل كده الساعة 3:50 PM.')
        ->and(Attendance::query()->sole()->status)->toBe(AttendanceStatus::Present);
});

it('turns an absence recorded earlier into attendance when the student arrives', function (): void {
    checkInAt('15:30');
    Attendance::query()->sole()->update(['status' => AttendanceStatus::Absent, 'checked_in_at' => null]);

    expect(checkInAt('16:40')->outcome)->toBe(CheckInOutcome::Late)
        ->and(Attendance::query()->sole()->status)->toBe(AttendanceStatus::Late);
});

it('reminds the door staff of what the student owes', function (): void {
    expect(checkInAt('16:00')->balanceWarning())->toBeNull();

    Charge::factory()->for($this->student, 'student')->create(['amount' => 250]);

    expect(checkInAt('16:05')->balanceWarning())->toBe('عليه 250.00 ج.م');
});

it('accepts the mobile number or a code in Arabic digits', function (string $input): void {
    expect(checkInAt('16:00', $input)->student?->is($this->student))->toBeTrue();
})->with([
    'mobile number' => ['01011111111'],
    'arabic digits' => fn () => strtr($this->student->profile->code, ['0' => '٠', '1' => '١', '2' => '٢', '3' => '٣', '4' => '٤', '5' => '٥', '6' => '٦', '7' => '٧', '8' => '٨', '9' => '٩']),
]);

it('reports an unknown code', function (string $input): void {
    expect(checkInAt('16:00', $input)->outcome)->toBe(CheckInOutcome::UnknownStudent);
})->with(['9999', 'abc']);

it('checks students in from the door screen', function (): void {
    $assistant = User::factory()->assistant()->withPermissions(Permission::TakeAttendance)->create();
    test()->travelTo(Carbon::parse('2026-12-12 15:55'));

    $this->actingAs($assistant);

    livewire(CheckIn::class)
        ->fillForm(['code' => $this->student->profile->code])
        ->call('checkIn')
        ->assertHasNoFormErrors()
        ->assertFormSet(['code' => null])
        ->assertSee('اتسجل حضوره في Physics.')
        ->assertSee($this->student->name);

    expect(Attendance::query()->sole()->recorded_by)->toBe($assistant->id);
});

it('keeps the door screen from staff who cannot take attendance', function (): void {
    $this->actingAs(User::factory()->assistant()->withPermissions(Permission::ManageStudents)->create())
        ->get('http://mostkbal.test/dashboard/check-in')
        ->assertForbidden();
});
