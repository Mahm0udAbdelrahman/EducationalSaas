<?php

namespace App\Actions\Finance;

use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * Cancels a receipt issued by mistake: the money it settled becomes due again, and the receipt stays on record.
 */
class VoidPayment
{
    public function handle(Payment $payment, User $voidedBy, string $reason): void
    {
        DB::transaction(function () use ($payment, $voidedBy, $reason): void {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->getKey());

            if ($payment->isVoided()) {
                return;
            }

            $payment->allocations()->with('charge')->get()->each(function (PaymentAllocation $allocation): void {
                $allocation->charge->update([
                    'paid_amount' => (string) BigDecimal::of($allocation->charge->paid_amount)->minus($allocation->amount),
                ]);
            });

            $payment->update(['voided_at' => now(), 'voided_by' => $voidedBy->id, 'void_reason' => $reason]);
        });
    }
}
