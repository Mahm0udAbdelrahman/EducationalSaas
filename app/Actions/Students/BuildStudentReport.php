<?php

namespace App\Actions\Students;

use App\Data\StudentReport;
use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Gathers a student's attendance per group and exam results with their place, for staff and for parents.
 * Excused absences are left out of the attendance rate, so they do not count against the student.
 */
class BuildStudentReport
{
    public function handle(Student $student, CarbonInterface $from, CarbonInterface $until, bool $publishedExamsOnly = false): StudentReport
    {
        return new StudentReport(
            student: $student,
            from: $from,
            until: $until,
            attendance: $this->attendance($student, $from, $until),
            exams: $this->exams($student, $from, $until, $publishedExamsOnly),
            balance: $student->balance(),
        );
    }

    /**
     * @return list<array{group: string, teacher: ?string, attended: int, absent: int, late: int, total: int, rate: ?int}>
     */
    private function attendance(Student $student, CarbonInterface $from, CarbonInterface $until): array
    {
        return $student->attendances()
            ->whereHas('classSession', fn (Builder $query) => $query->whereBetween('date', [$from->toDateString(), $until->toDateString()]))
            ->whereNot('status', AttendanceStatus::Excused)
            ->with('classSession.studyGroup.teacher:id,name')
            ->get()
            ->groupBy(fn (Attendance $attendance): int => $attendance->classSession->study_group_id)
            ->map(function (Collection $attendances): array {
                $group = $attendances->first()->classSession->studyGroup;
                $attended = $attendances->filter(fn (Attendance $attendance): bool => $attendance->status->attended())->count();

                return [
                    'group' => $group->name,
                    'teacher' => $group->teacher?->name,
                    'attended' => $attended,
                    'absent' => $attendances->where('status', AttendanceStatus::Absent)->count(),
                    'late' => $attendances->where('status', AttendanceStatus::Late)->count(),
                    'total' => $attendances->count(),
                    'rate' => (int) round($attended / $attendances->count() * 100),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return list<array{date: CarbonInterface, exam: string, group: string, score: ?float, max: float, percentage: ?float, rank: ?int, ranked: int, was_absent: bool}>
     */
    private function exams(Student $student, CarbonInterface $from, CarbonInterface $until, bool $publishedExamsOnly): array
    {
        return $student->examResults()
            ->whereHas('exam', fn (Builder $query) => $query
                ->whereBetween('held_on', [$from->toDateString(), $until->toDateString()])
                ->when($publishedExamsOnly, fn (Builder $query) => $query->whereNotNull('published_at')))
            ->with(['exam.studyGroup:id,name', 'exam.course:id,title'])
            ->get()
            ->sortBy(fn (ExamResult $result): string => $result->exam->held_on->toDateString())
            ->map(function (ExamResult $result): array {
                /** @var Exam $exam */
                $exam = $result->exam;
                $ranks = $exam->ranks();

                return [
                    'date' => $exam->held_on,
                    'exam' => $exam->title,
                    'group' => $exam->audienceName(),
                    'score' => $result->score === null ? null : (float) $result->score,
                    'max' => (float) $exam->max_score,
                    'percentage' => $result->percentage(),
                    'rank' => $ranks[$result->student_id] ?? null,
                    'ranked' => $ranks->count(),
                    'was_absent' => $result->was_absent,
                ];
            })
            ->values()
            ->all();
    }
}
