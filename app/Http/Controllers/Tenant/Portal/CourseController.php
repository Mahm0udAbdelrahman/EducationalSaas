<?php

namespace App\Http\Controllers\Tenant\Portal;

use App\Actions\Courses\PurchaseCourse;
use App\Attributes\CurrentTenant;
use App\Exceptions\WalletOperationFailed;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Student;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Online courses in the portal: the student's own, the ones they can buy, and each course's lessons.
 */
class CourseController extends Controller
{
    public function index(Request $request, Student $student, #[CurrentTenant] Tenant $tenant): View
    {
        $this->authorizeFollower($request->user(), $student);

        $student->load('profile');
        $ownedIds = $student->coursePurchases()
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->pluck('course_id');

        return view('portal.courses', [
            'tenant' => $tenant,
            'student' => $student,
            'courses' => Course::query()->offeredTo($student)->with('teacher:id,name')->withCount('lessons')->latest()->get(),
            'ownedIds' => $ownedIds,
            'balance' => $student->walletBalance(),
        ]);
    }

    public function show(Request $request, Student $student, Course $course, #[CurrentTenant] Tenant $tenant): View
    {
        $this->authorizeFollower($request->user(), $student);
        abort_unless(Course::query()->offeredTo($student->load('profile'))->whereKey($course->getKey())->exists() || $course->activePurchaseOf($student), 404);

        return view('portal.course', [
            'tenant' => $tenant,
            'student' => $student,
            'course' => $course->load('lessons'),
            'purchase' => $course->activePurchaseOf($student),
            'exams' => $course->exams()->where('is_online', true)->orderBy('opens_at')->get(),
            'balance' => $student->walletBalance(),
        ]);
    }

    public function purchase(Request $request, Student $student, Course $course, PurchaseCourse $purchaseCourse): RedirectResponse
    {
        $this->authorizeFollower($request->user(), $student);

        try {
            $purchaseCourse->handle($student->load('profile'), $course, $request->user());
        } catch (WalletOperationFailed $exception) {
            return back()->withErrors(['purchase' => $exception->getMessage()]);
        }

        return redirect()
            ->route('tenant.portal.courses.show', [$student, $course])
            ->with('status', __('The course is yours. Enjoy learning!'));
    }

    private function authorizeFollower(?User $user, Student $student): void
    {
        abort_unless($user?->follows($student), 404);
    }
}
