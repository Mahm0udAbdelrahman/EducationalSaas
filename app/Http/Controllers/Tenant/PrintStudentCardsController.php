<?php

namespace App\Http\Controllers\Tenant;

use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Http\Requests\PrintStudentCardsRequest;
use App\Models\Student;
use App\Models\Tenant;
use chillerlan\QRCode\QRCode;
use Illuminate\Contracts\View\View;

/**
 * A print-ready page of ID cards whose QR code holds the student code, for the check-in scanner.
 */
class PrintStudentCardsController extends Controller
{
    public function __invoke(PrintStudentCardsRequest $request, #[CurrentTenant] Tenant $tenant): View
    {
        $qrCode = new QRCode;

        $cards = Student::query()
            ->whereKey($request->studentIds())
            ->whereHas('profile')
            ->with('profile.stage')
            ->orderBy('name')
            ->get()
            ->map(fn (Student $student): array => [
                'student' => $student,
                'qr' => $qrCode->render($student->profile->code),
            ]);

        abort_if($cards->isEmpty(), 404);

        return view('tenant.student-cards', ['tenant' => $tenant, 'cards' => $cards]);
    }
}
