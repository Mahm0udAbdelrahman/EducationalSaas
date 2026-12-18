<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Actions\Students\BuildStudentReport;
use App\Attributes\CurrentTenant;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Exam;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Everything about one student for them or their parents: timetable, upcoming sessions,
 * attendance, published grades, what is still owed and the receipts paid.
 */
class ShowStudentController extends Controller
{
    private const int REPORT_MONTHS = 3;

    public function __invoke(Request $request, Student $student, BuildStudentReport $buildStudentReport, #[CurrentTenant] Tenant $tenant): View
    {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->follows($student), 404);

        $student->load(['profile.stage', 'studyGroups' => fn ($query) => $query->with(['teacher:id,name', 'subject:id,name', 'schedules.room:id,name'])]);

        return view('portal.student', [
            'tenant' => $tenant,
            'user' => $user,
            'student' => $student,
            'hasSiblings' => $user->portalStudents()->count() > 1,
            'report' => $buildStudentReport->handle($student, today()->subMonths(self::REPORT_MONTHS)->startOfMonth(), today(), publishedExamsOnly: true),
            'upcomingSessions' => ClassSession::query()
                ->whereIn('study_group_id', $student->studyGroups->modelKeys())
                ->where('status', SessionStatus::Scheduled)
                ->whereDate('date', '>=', today())
                ->with(['studyGroup:id,name', 'room:id,name'])
                ->orderBy('date')
                ->orderBy('starts_at')
                ->limit(5)
                ->get(),
            'recentAttendance' => $student->attendances()
                ->with('classSession.studyGroup:id,name')
                ->latest('id')
                ->limit(10)
                ->get(),
            'outstandingCharges' => $student->charges()->outstanding()->get(),
            'payments' => $student->payments()->valid()->latest('paid_at')->limit(20)->get(),
            'onlineExams' => $this->openOnlineExams($student),
            'walletBalance' => $student->walletBalance(),
        ]);
    }

    /**
     * Online exams of the student's groups and courses that can be taken now, or were taken.
     *
     * @return Collection<int, Exam>
     */
    private function openOnlineExams(Student $student): Collection
    {
        return Exam::query()
            ->where('is_online', true)
            ->where(fn ($query) => $query->whereNull('closes_at')->orWhere('closes_at', '>', now()->subDays(7)))
            ->with(['attempts' => fn ($query) => $query->where('student_id', $student->getKey())])
            ->latest('held_on')
            ->limit(20)
            ->get()
            ->filter(fn (Exam $exam): bool => $exam->candidates()->whereKey($student->getKey())->exists())
            ->values();
    }
}
