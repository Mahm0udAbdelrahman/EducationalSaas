<?php

namespace App\Actions\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use App\Models\User;

/**
 * Sets a student's attendance by hand, as a teacher or assistant does from the session sheet.
 */
class RecordAttendance
{
    public function handle(ClassSession $session, Student $student, AttendanceStatus $status, User $recordedBy): Attendance
    {
        $attendance = Attendance::query()->firstOrNew(['class_session_id' => $session->id, 'student_id' => $student->id]);

        $attendance->fill([
            'status' => $status,
            'checked_in_at' => $status->attended() ? ($attendance->checked_in_at ?? now()) : null,
            'recorded_by' => $recordedBy->id,
        ])->save();

        return $attendance;
    }
}
