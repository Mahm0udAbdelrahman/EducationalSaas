<?php

namespace App\Actions\Attendance;

use App\Actions\Messaging\NotifyGuardians;
use App\Data\CheckInResult;
use App\Enums\AttendanceStatus;
use App\Enums\CheckInOutcome;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use App\Rules\EgyptianPhone;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Records a student's arrival from a scanned card or a typed student code or mobile number.
 */
class CheckInStudent
{
    /**
     * How early before a session starts its students can check in.
     */
    public const int OPENS_MINUTES_BEFORE = 60;

    public function __construct(
        private readonly OpenSessionsForDate $openSessionsForDate,
        private readonly NotifyGuardians $notifyGuardians,
    ) {}

    public function handle(string $input, ?User $recordedBy = null, ?CarbonInterface $at = null): CheckInResult
    {
        $at ??= now();
        $student = $this->findStudent($input);

        if ($student === null) {
            return new CheckInResult(CheckInOutcome::UnknownStudent);
        }

        $studyGroupIds = $student->studyGroups()->pluck('study_groups.id')->all();
        $this->openSessionsForDate->handle($at, $studyGroupIds);

        $session = $this->currentSession($studyGroupIds, $at);

        if ($session === null) {
            return new CheckInResult(CheckInOutcome::NoSessionNow, $student);
        }

        $attendance = Attendance::query()->firstOrNew(['class_session_id' => $session->id, 'student_id' => $student->id]);

        if ($attendance->exists && $attendance->status->attended()) {
            return new CheckInResult(CheckInOutcome::AlreadyCheckedIn, $student, $session, $attendance, $student->balance());
        }

        $isLate = $at->greaterThan($session->startsAt()->addMinutes($this->tenant()->lateAfterMinutes()));

        $attendance->fill([
            'status' => $isLate ? AttendanceStatus::Late : AttendanceStatus::Present,
            'checked_in_at' => $at,
            'recorded_by' => $recordedBy?->id,
        ])->save();

        $this->notifyGuardians->checkedIn($attendance->setRelation('classSession', $session)->setRelation('student', $student));

        return new CheckInResult($isLate ? CheckInOutcome::Late : CheckInOutcome::OnTime, $student, $session, $attendance, $student->balance());
    }

    /**
     * Cards carry the student code; staff may also type the student's mobile number.
     */
    private function findStudent(string $input): ?Student
    {
        $digits = EgyptianPhone::normalize($input);

        if ($digits === '') {
            return null;
        }

        return Student::query()
            ->where(fn (Builder $query) => $query
                ->whereRelation('profile', 'code', $digits)
                ->when(strlen($digits) === 11, fn (Builder $query) => $query->orWhere('phone', $digits)))
            ->first();
    }

    /**
     * The open session the student can enter now; when two qualify, the one starting first.
     *
     * @param  list<int>  $studyGroupIds
     */
    private function currentSession(array $studyGroupIds, CarbonInterface $at): ?ClassSession
    {
        return ClassSession::query()
            ->onDate($at)
            ->open()
            ->whereIn('study_group_id', $studyGroupIds)
            ->where('starts_at', '<=', $at->copy()->addMinutes(self::OPENS_MINUTES_BEFORE)->format('H:i:s'))
            ->where('ends_at', '>', $at->format('H:i:s'))
            ->orderBy('starts_at')
            ->with('studyGroup:id,name')
            ->first();
    }

    private function tenant(): Tenant
    {
        /** @var Tenant */
        return tenancy()->tenant;
    }
}
