<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Actions\Exams\StartExamAttempt;
use App\Actions\Exams\SubmitExamAttempt;
use App\Attributes\CurrentTenant;
use App\Exceptions\ExamUnavailable;
use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Online exams are taken by the student themself, signed in with their own number; parents only see the result.
 */
class OnlineExamController extends Controller
{
    public function show(Request $request, Student $student, Exam $exam, #[CurrentTenant] Tenant $tenant): View
    {
        $this->authorizeStudent($request->user(), $student);
        abort_unless($exam->is_online && $exam->candidates()->whereKey($student->getKey())->exists(), 404);

        $attempt = $exam->attempts()->where('student_id', $student->getKey())->first();

        return view('portal.exam', [
            'tenant' => $tenant,
            'student' => $student,
            'exam' => $exam,
            'attempt' => $attempt,
            'questions' => $attempt !== null && ! $attempt->isSubmitted() ? $exam->questions()->get() : collect(),
            'questionCount' => $exam->questions()->count(),
        ]);
    }

    public function start(Request $request, Student $student, Exam $exam, StartExamAttempt $startExamAttempt): RedirectResponse
    {
        $this->authorizeStudent($request->user(), $student);

        try {
            $startExamAttempt->handle($exam, $student);
        } catch (ExamUnavailable $exception) {
            return back()->withErrors(['exam' => $exception->getMessage()]);
        }

        return redirect()->route('tenant.portal.exams.show', [$student, $exam]);
    }

    public function submit(Request $request, Student $student, Exam $exam, SubmitExamAttempt $submitExamAttempt): RedirectResponse
    {
        $this->authorizeStudent($request->user(), $student);

        $attempt = $exam->attempts()->where('student_id', $student->getKey())->firstOrFail();
        $validated = $request->validate(['answers' => ['array'], 'answers.*' => ['integer', 'min:0', 'max:9']]);

        $submitExamAttempt->handle($attempt, $validated['answers'] ?? []);

        return redirect()->route('tenant.portal.exams.show', [$student, $exam]);
    }

    private function authorizeStudent(?User $user, Student $student): void
    {
        abort_unless($user !== null && $user->getKey() === $student->getKey(), 404);
    }
}
