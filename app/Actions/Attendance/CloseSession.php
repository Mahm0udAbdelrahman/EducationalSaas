<?php

namespace App\Actions\Attendance;

use App\Actions\Messaging\NotifyGuardians;
use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Ends a session: every enrolled student who has no attendance yet is recorded as absent,
 * and the parents of every absent student are told.
 */
class CloseSession
{
    public function __construct(private readonly NotifyGuardians $notifyGuardians) {}

    /**
     * @return int How many students were marked absent.
     */
    public function handle(ClassSession $session, User $closedBy): int
    {
        $absentCount = DB::transaction(function () use ($session, $closedBy): int {
            $absentStudentIds = $session->studyGroup->students()
                ->whereDoesntHave('attendances', fn (Builder $query) => $query->where('class_session_id', $session->id))
                ->pluck('users.id');

            Attendance::query()->insert($absentStudentIds->map(fn (int $studentId): array => [
                'class_session_id' => $session->id,
                'student_id' => $studentId,
                'status' => AttendanceStatus::Absent->value,
                'recorded_by' => $closedBy->id,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());

            $session->update(['status' => SessionStatus::Completed, 'closed_at' => now()]);

            return $absentStudentIds->count();
        });

        $session->attendances()
            ->where('status', AttendanceStatus::Absent)
            ->with('student')
            ->get()
            ->each(fn (Attendance $attendance) => $this->notifyGuardians->absent($attendance->setRelation('classSession', $session)));

        return $absentCount;
    }
}
