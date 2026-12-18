<?php

namespace App\Actions\Finance;

use App\Models\PaymentAllocation;
use App\Models\User;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Splits the money collected in a period between the center and each teacher,
 * using the share each charge recorded when it was made. Voided receipts do not count.
 */
class SummarizeRevenue
{
    /**
     * @return Collection<int, array{teacher: string, collected: BigDecimal, center_share: BigDecimal, teacher_share: BigDecimal}>
     */
    public function handle(CarbonInterface $from, CarbonInterface $until): Collection
    {
        $rows = PaymentAllocation::query()
            ->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
            ->join('charges', 'charges.id', '=', 'payment_allocations.charge_id')
            ->leftJoin('study_groups', 'study_groups.id', '=', 'charges.study_group_id')
            ->whereNull('payments.voided_at')
            ->whereBetween('payments.paid_at', [$from->copy()->startOfDay(), $until->copy()->endOfDay()])
            ->groupBy('study_groups.teacher_id')
            ->toBase()
            ->selectRaw('study_groups.teacher_id, sum(payment_allocations.amount) as collected')
            ->selectRaw('sum(payment_allocations.amount * charges.center_share_percentage) / 100 as center_share')
            ->get();

        $teacherNames = User::query()->whereKey($rows->pluck('teacher_id')->filter())->pluck('name', 'id');

        return $rows
            ->map(function (object $row) use ($teacherNames): array {
                $collected = BigDecimal::of($row->collected)->toScale(2);
                $centerShare = BigDecimal::of($row->center_share)->toScale(2, RoundingMode::HalfUp);

                return [
                    'teacher' => $teacherNames[$row->teacher_id] ?? __('Without a group'),
                    'collected' => $collected,
                    'center_share' => $centerShare,
                    'teacher_share' => $collected->minus($centerShare),
                ];
            })
            ->sortByDesc(fn (array $line): float => $line['collected']->toFloat())
            ->values();
    }
}
