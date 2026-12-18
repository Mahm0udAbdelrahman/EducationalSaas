<?php

namespace App\Http\Controllers\Tenant;

use App\Actions\Students\BuildStudentReport;
use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * A printable A4 report of one student's attendance, grades and balance, from the start of the month by default.
 */
class PrintStudentReportController extends Controller
{
    public function __invoke(Request $request, Student $student, BuildStudentReport $buildStudentReport, #[CurrentTenant] Tenant $tenant): View
    {
        Gate::authorize('view', $student);

        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($validated['from'] ?? today()->subMonths(2)->startOfMonth());
        $until = Carbon::parse($validated['until'] ?? today());

        return view('tenant.student-report', [
            'tenant' => $tenant,
            'report' => $buildStudentReport->handle($student->load('profile.stage'), $from, $until),
        ]);
    }
}
