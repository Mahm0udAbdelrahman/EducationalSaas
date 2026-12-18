<?php

namespace App\Http\Controllers\Tenant;

use App\Attributes\CurrentTenant;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * A receipt sized for an 80mm thermal printer, which also prints fine on A4.
 */
class PrintReceiptController extends Controller
{
    public function __invoke(Payment $payment, #[CurrentTenant] Tenant $tenant): View
    {
        Gate::authorize('view', $payment);

        $payment->load(['student.profile', 'receivedBy', 'allocations.charge']);

        return view('tenant.receipt', [
            'tenant' => $tenant,
            'payment' => $payment,
            'balance' => $payment->student->balance(),
        ]);
    }
}
