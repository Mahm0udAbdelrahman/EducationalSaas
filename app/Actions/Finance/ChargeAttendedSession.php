<?php

namespace App\Actions\Finance;

use App\Enums\BillingCycle;
use App\Enums\ChargeType;
use App\Models\Attendance;
use App\Models\Charge;

/**
 * Keeps per-session fees in step with attendance: attending a per-session group creates its fee,
 * and turning that into an absence removes the fee again unless money was already paid on it.
 */
class ChargeAttendedSession
{
    public function handle(Attendance $attendance): void
    {
        $session = $attendance->classSession;
        $group = $session->studyGroup;

        if ($group->billing_cycle !== BillingCycle::PerSession) {
            return;
        }

        $existing = Charge::query()
            ->where('student_id', $attendance->student_id)
            ->where('class_session_id', $session->id)
            ->first();

        if (! $attendance->status->attended()) {
            if ($existing !== null && $existing->allocations()->doesntExist() && $existing->waived_at === null) {
                $existing->delete();
            }

            return;
        }

        if ($existing !== null) {
            return;
        }

        $discount = (int) $group->students()->whereKey($attendance->student_id)->value('discount_percentage');
        $amount = $group->priceAfterDiscount($discount);

        if ($amount->isZero()) {
            return;
        }

        Charge::query()->createOrFirst(
            ['student_id' => $attendance->student_id, 'class_session_id' => $session->id],
            [
                'study_group_id' => $group->id,
                'type' => ChargeType::Session,
                'description' => __(':group — session of :date', ['group' => $group->name, 'date' => $session->date->translatedFormat('j F')]),
                'amount' => (string) $amount,
                'center_share_percentage' => $group->center_share_percentage,
            ],
        );
    }
}
