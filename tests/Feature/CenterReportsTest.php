<?php

use App\Actions\Reports\BuildCenterReport;
use App\Enums\AttendanceStatus;
use App\Enums\Permission;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\ClassSession;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudyGroup;
use App\Models\User;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    enterTenant();
    $this->travelTo(Carbon::parse('2026-12-20 12:00'));

    $this->group = StudyGroup::factory()->create(['name' => 'فيزياء 3 ث']);
    [$this->regular, $this->absentee] = Student::factory()->withProfile()->count(2)->create();
});

function recordSessions(StudyGroup $group, Student $student, AttendanceStatus ...$statuses): void
{
    foreach ($statuses as $day => $status) {
        $session = ClassSession::factory()->for($group)->create(['date' => Carbon::parse('2026-12-01')->addDays($day)]);
        Attendance::factory()->for($session)->for($student, 'student')->status($status)->create();
    }
}

it('rates each group\'s attendance and flags students who keep missing sessions', function (): void {
    recordSessions($this->group, $this->regular, AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Excused);
    recordSessions($this->group, $this->absentee, AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Absent);

    $report = app(BuildCenterReport::class);
    $from = Carbon::parse('2026-12-01');
    $until = Carbon::parse('2026-12-31');

    expect($report->groupAttendance($from, $until)->sole())
        ->toMatchArray(['group' => 'فيزياء 3 ث', 'attended' => 2, 'absent' => 3, 'rate' => 40]);

    expect($report->frequentAbsentees($from, $until, 3)->sole())
        ->student->id->toBe($this->absentee->id)
        ->absences->toBe(3);

    expect($report->frequentAbsentees($from, $until, 4))->toBeEmpty();
});

it('compares billed and collected money month by month, leaving out waived fees and voided receipts', function (): void {
    Charge::factory()->for($this->regular, 'student')->forMonth('2026-11-01')->create(['amount' => 300]);
    Charge::factory()->for($this->regular, 'student')->forMonth('2026-12-01')->create(['amount' => 300]);
    Charge::factory()->for($this->regular, 'student')->forMonth('2026-12-01')->create(['amount' => 500, 'waived_at' => now()]);
    Payment::factory()->for($this->regular, 'student')->create(['amount' => 200, 'paid_at' => '2026-12-05']);
    Payment::factory()->for($this->regular, 'student')->create(['amount' => 999, 'paid_at' => '2026-12-06', 'voided_at' => now()]);

    $months = app(BuildCenterReport::class)->monthlyCollection(2)
        ->map(fn (array $line): array => [$line['month']->format('Y-m'), (string) $line['billed'], (string) $line['collected']])
        ->all();

    expect($months)->toBe([['2026-11', '300.00', '0.00'], ['2026-12', '300.00', '200.00']]);
});

it('lists the students who owe the most, biggest balance first', function (): void {
    Charge::factory()->for($this->regular, 'student')->forMonth('2026-10-01')->create(['amount' => 100]);
    Charge::factory()->for($this->absentee, 'student')->forMonth('2026-12-01')->create(['amount' => 450]);
    Charge::factory()->for(Student::factory()->create(), 'student')->paid()->create();

    $debtors = app(BuildCenterReport::class)->topDebtors(10);

    expect($debtors->map(fn (array $line): array => [$line['student']->id, (string) $line['balance']])->all())
        ->toBe([[$this->absentee->id, '450.00'], [$this->regular->id, '100.00']])
        ->and($debtors->last()['oldest_due']->toDateString())->toBe('2026-10-01');
});

it('shows the reports page to owners only', function (): void {
    recordSessions($this->group, $this->absentee, AttendanceStatus::Absent, AttendanceStatus::Absent, AttendanceStatus::Absent);
    Charge::factory()->for($this->absentee, 'student')->create(['amount' => 450]);

    $this->actingAs(User::factory()->owner()->create())
        ->get('http://mostkbal.test/dashboard/reports')
        ->assertOk()
        ->assertSee('فيزياء 3 ث')
        ->assertSee($this->absentee->name);

    $this->actingAs(User::factory()->teacher()->withPermissions(...Permission::cases())->create())
        ->get('http://mostkbal.test/dashboard/reports')
        ->assertForbidden();
});
