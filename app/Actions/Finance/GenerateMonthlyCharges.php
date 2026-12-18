<?php

namespace App\Actions\Finance;

use App\Enums\BillingCycle;
use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\Student;
use App\Models\StudyGroup;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Bills every student of every active monthly group for one month.
 * Safe to run again: a student is billed once per group and month, and fully exempt students are skipped.
 */
class GenerateMonthlyCharges
{
    /**
     * @return int How many charges were created.
     */
    public function handle(CarbonInterface $month): int
    {
        $period = $month->copy()->startOfMonth();
        $created = 0;

        StudyGroup::query()
            ->active()
            ->where('billing_cycle', BillingCycle::Monthly)
            ->with(['students' => fn (BelongsToMany $query) => $query->wherePivot('enrolled_at', '<=', $period->copy()->endOfMonth()->toDateString())])
            ->each(function (StudyGroup $group) use ($period, &$created): void {
                foreach ($group->students as $student) {
                    $created += (int) $this->bill($group, $student, $period);
                }
            });

        return $created;
    }

    private function bill(StudyGroup $group, Student $student, CarbonInterface $period): bool
    {
        $amount = $group->priceAfterDiscount($student->pivot->discount_percentage);

        if ($amount->isZero()) {
            return false;
        }

        return Charge::query()->createOrFirst(
            ['student_id' => $student->id, 'study_group_id' => $group->id, 'period' => $period->toDateString()],
            [
                'type' => ChargeType::Monthly,
                'description' => "{$group->name} — {$period->translatedFormat('F Y')}",
                'amount' => (string) $amount,
                'center_share_percentage' => $group->center_share_percentage,
            ],
        )->wasRecentlyCreated;
    }
}
