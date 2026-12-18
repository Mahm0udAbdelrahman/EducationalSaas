<?php

namespace App\Actions\Finance;

use App\Actions\Messaging\NotifyGuardians;
use App\Enums\PaymentMethod;
use App\Exceptions\InvalidPayment;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Brick\Math\BigDecimal;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Receives money from a student and settles their charges with it, oldest first, then tells the parents.
 */
class CollectPayment
{
    public function __construct(private readonly NotifyGuardians $notifyGuardians) {}

    /**
     * @param  list<int>|null  $chargeIds  Settle only these charges, or null for any outstanding charge.
     *
     * @throws InvalidPayment
     */
    public function handle(
        Student $student,
        string $amount,
        PaymentMethod $method,
        User $receivedBy,
        ?array $chargeIds = null,
        ?string $notes = null,
    ): Payment {
        $amount = BigDecimal::of($amount)->toScale(2);

        throw_unless($amount->isPositive(), InvalidPayment::notPositive());

        $payment = DB::transaction(function () use ($student, $amount, $method, $receivedBy, $chargeIds, $notes): Payment {
            $charges = $student->charges()
                ->outstanding()
                ->when($chargeIds !== null, fn (Builder $query) => $query->whereKey($chargeIds))
                ->lockForUpdate()
                ->get();

            $outstanding = $charges->reduce(fn (BigDecimal $total, Charge $charge) => $total->plus($charge->remaining()), BigDecimal::zero());

            throw_if($outstanding->isZero(), InvalidPayment::nothingDue());
            throw_if($amount->isGreaterThan($outstanding), InvalidPayment::exceedsBalance($outstanding));

            $payment = Payment::query()->create([
                'receipt_number' => $this->nextReceiptNumber(),
                'student_id' => $student->id,
                'amount' => (string) $amount,
                'method' => $method,
                'received_by' => $receivedBy->id,
                'paid_at' => now(),
                'notes' => $notes,
            ]);

            $unallocated = $amount;

            foreach ($charges as $charge) {
                if ($unallocated->isZero()) {
                    break;
                }

                $part = BigDecimal::min($unallocated, $charge->remaining());

                $payment->allocations()->create(['charge_id' => $charge->id, 'amount' => (string) $part]);
                $charge->update(['paid_amount' => (string) BigDecimal::of($charge->paid_amount)->plus($part)]);

                $unallocated = $unallocated->minus($part);
            }

            return $payment;
        });

        $this->notifyGuardians->paymentReceived($payment->setRelation('student', $student));

        return $payment;
    }

    /**
     * Receipt numbers run without gaps; the lock makes concurrent collections wait their turn.
     */
    private function nextReceiptNumber(): int
    {
        return (int) Payment::query()->lockForUpdate()->max('receipt_number') + 1;
    }
}
