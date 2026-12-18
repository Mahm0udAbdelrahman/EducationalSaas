<?php

use App\Actions\Attendance\OpenSessionsForDate;
use App\Enums\AttendanceStatus;
use App\Enums\Permission;
use App\Enums\SessionStatus;
use App\Enums\Weekday;
use App\Filament\Dashboard\Resources\ClassSessions\Pages\ListClassSessions;
use App\Filament\Dashboard\Resources\ClassSessions\Pages\TakeAttendance;
use App\Filament\Dashboard\Resources\Students\Pages\EditStudent;
use App\Filament\Dashboard\Resources\Students\RelationManagers\AttendancesRelationManager;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\GroupSchedule;
use App\Models\Room;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Livewire\Features\SupportTesting\Testable;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    enterTenant();

    $this->owner = User::factory()->owner()->create();
    $this->session = ClassSession::factory()->create();
    $this->students = Student::factory()->withProfile()->count(3)->create();
    $this->session->studyGroup->students()->attach($this->students, ['enrolled_at' => now()]);
});

function attendanceSheet(): Testable
{
    return livewire(TakeAttendance::class, ['record' => test()->session->getRouteKey()]);
}

it('marks a student from the sheet', function (): void {
    $this->actingAs($this->owner);

    attendanceSheet()->callAction(TestAction::make('mark_excused')->table($this->students[0]));

    expect(Attendance::query()->sole())
        ->student_id->toBe($this->students[0]->id)
        ->status->toBe(AttendanceStatus::Excused)
        ->checked_in_at->toBeNull()
        ->recorded_by->toBe($this->owner->id);
});

it('marks several students at once', function (): void {
    $this->actingAs($this->owner);

    attendanceSheet()
        ->selectTableRecords($this->students->take(2)->modelKeys())
        ->callAction(TestAction::make('mark_selected_present')->table()->bulk());

    expect(Attendance::query()->where('status', AttendanceStatus::Present)->pluck('student_id')->all())
        ->toEqualCanonicalizing($this->students->take(2)->modelKeys());
});

it('closes a session and marks everyone without attendance absent', function (): void {
    Attendance::factory()->for($this->session)->for($this->students[0], 'student')->create();

    $this->actingAs($this->owner);

    attendanceSheet()
        ->callAction('close')
        ->assertNotified('الحصة اتقفلت. واتسجل 2 طالب غايب.');

    expect($this->session->refresh()->status)->toBe(SessionStatus::Completed)
        ->and($this->session->attendances()->pluck('status', 'student_id')->all())->toBe([
            $this->students[0]->id => AttendanceStatus::Present,
            $this->students[1]->id => AttendanceStatus::Absent,
            $this->students[2]->id => AttendanceStatus::Absent,
        ]);
});

it('lets teachers keep the sheets of their own groups only', function (): void {
    $teacher = $this->session->studyGroup->teacher;
    $teacher->update(['permissions' => [Permission::TakeAttendance]]);
    $otherSession = ClassSession::factory()->create();

    $this->actingAs($teacher);

    $this->get("http://mostkbal.test/dashboard/sessions/{$this->session->id}/attendance")->assertOk();
    $this->get("http://mostkbal.test/dashboard/sessions/{$otherSession->id}/attendance")->assertNotFound();

    livewire(ListClassSessions::class)
        ->assertCanSeeTableRecords([$this->session])
        ->assertCanNotSeeTableRecords([$otherSession]);
});

it('lets assistants keep the sheets of every group', function (): void {
    $assistant = User::factory()->assistant()->withPermissions(Permission::TakeAttendance)->create();

    expect($assistant->can('update', $this->session))->toBeTrue()
        ->and($assistant->can('update', ClassSession::factory()->create()))->toBeTrue();
});

it('only deletes an extra session that nobody attended', function (): void {
    $extra = ClassSession::factory()->create();
    $scheduled = ClassSession::factory()->create(['group_schedule_id' => GroupSchedule::factory()]);
    $attended = ClassSession::factory()->create();
    Attendance::factory()->for($attended)->create();

    expect($this->owner->can('delete', $extra))->toBeTrue()
        ->and($this->owner->can('delete', $scheduled))->toBeFalse()
        ->and($this->owner->can('delete', $attended))->toBeFalse();
});

it('opens each scheduled session once, for active groups only', function (): void {
    $room = Room::factory()->create();
    $schedule = GroupSchedule::factory()->for($room)->create(['day_of_week' => Weekday::Saturday, 'starts_at' => '10:00', 'ends_at' => '12:00']);
    GroupSchedule::factory()->for(StudyGroup::factory()->create(['is_active' => false]))->create(['day_of_week' => Weekday::Saturday]);
    GroupSchedule::factory()->create(['day_of_week' => Weekday::Sunday]);
    $saturday = Carbon::parse('2026-12-12');

    app(OpenSessionsForDate::class)->handle($saturday);
    app(OpenSessionsForDate::class)->handle($saturday);

    expect(ClassSession::query()->onDate($saturday)->sole())
        ->group_schedule_id->toBe($schedule->id)
        ->room_id->toBe($room->id)
        ->starts_at->toBe('10:00:00');
});

it('shows a student\'s attendance rate without excused absences', function (): void {
    $student = $this->students[0];
    foreach ([AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Absent, AttendanceStatus::Excused] as $status) {
        Attendance::factory()->for($student, 'student')->status($status)->create();
    }

    $this->actingAs($this->owner);

    livewire(AttendancesRelationManager::class, ['ownerRecord' => $student, 'pageClass' => EditStudent::class])
        ->assertSee('نسبة الحضور: 67% (2 من 3 حصة)')
        ->assertCanSeeTableRecords($student->attendances);
});
