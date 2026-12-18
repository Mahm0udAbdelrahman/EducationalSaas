<?php

namespace App\Actions\Reports;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\Student;
use App\Models\StudyGroup;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The figures an owner checks to run the center: attendance per group, students who keep missing
 * sessions, what was billed and collected each month, and who owes the most.
 * Excused absences never count against a student or a group.
 */
class BuildCenterReport
{
    /**
     * @return Collection<int, array{group: string, teacher: ?string, sessions: int, attended: int, absent: int, rate: ?int}>
     */
    public function groupAttendance(CarbonInterface $from, CarbonInterface $until): Collection
    {
        $rows = Attendance::query()
            ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
            ->whereBetween('class_sessions.date', [$from->toDateString(), $until->toDateString()])
            ->whereNot('attendances.status', AttendanceStatus::Excused)
            ->groupBy('class_sessions.study_group_id')
            ->toBase()
            ->selectRaw('class_sessions.study_group_id, count(distinct class_sessions.id) as sessions, count(*) as total')
            ->selectRaw('sum(attendances.status in (?, ?)) as attended', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
            ->selectRaw('sum(attendances.status = ?) as absent', [AttendanceStatus::Absent->value])
            ->get()
            ->keyBy('study_group_id');

        return StudyGroup::query()
            ->whereKey($rows->keys())
            ->with('teacher:id,name')
            ->get()
            ->map(function (StudyGroup $group) use ($rows): array {
                $row = $rows[$group->getKey()];

                return [
                    'group' => $group->name,
                    'teacher' => $group->teacher?->name,
                    'sessions' => (int) $row->sessions,
                    'attended' => (int) $row->attended,
                    'absent' => (int) $row->absent,
                    'rate' => (int) $row->total === 0 ? null : (int) round($row->attended / $row->total * 100),
                ];
            })
            ->sortBy('rate')
            ->values();
    }

    /**
     * @return Collection<int, array{student: Student, absences: int, last_absence: Carbon}>
     */
    public function frequentAbsentees(CarbonInterface $from, CarbonInterface $until, int $minimumAbsences): Collection
    {
        $rows = Attendance::query()
            ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
            ->whereBetween('class_sessions.date', [$from->toDateString(), $until->toDateString()])
            ->where('attendances.status', AttendanceStatus::Absent)
            ->groupBy('attendances.student_id')
            ->havingRaw('count(*) >= ?', [$minimumAbsences])
            ->toBase()
            ->selectRaw('attendances.student_id, count(*) as absences, max(class_sessions.date) as last_absence')
            ->orderByDesc('absences')
            ->get();

        $students = Student::query()->whereKey($rows->pluck('student_id'))->with('profile')->get()->keyBy('id');

        return $rows
            ->filter(fn (object $row): bool => $students->has($row->student_id))
            ->map(fn (object $row): array => [
                'student' => $students[$row->student_id],
                'absences' => (int) $row->absences,
                'last_absence' => Carbon::parse($row->last_absence),
            ])
            ->values();
    }

    /**
     * What was billed for each month and what was actually received in it, oldest month first.
     *
     * @return Collection<int, array{month: Carbon, billed: BigDecimal, collected: BigDecimal}>
     */
    public function monthlyCollection(int $months): Collection
    {
        $firstMonth = today()->startOfMonth()->subMonths($months - 1);

        $billed = Charge::query()
            ->whereNull('waived_at')
            ->whereRaw('coalesce(period, date(created_at)) >= ?', [$firstMonth->toDateString()])
            ->toBase()
            ->selectRaw("date_format(coalesce(period, created_at), '%Y-%m') as month, sum(amount) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $collected = Payment::query()
            ->valid()
            ->where('paid_at', '>=', $firstMonth)
            ->toBase()
            ->selectRaw("date_format(paid_at, '%Y-%m') as month, sum(amount) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        return collect(range(0, $months - 1))->map(function (int $offset) use ($firstMonth, $billed, $collected): array {
            $month = $firstMonth->copy()->addMonths($offset);
            $key = $month->format('Y-m');

            return [
                'month' => $month,
                'billed' => BigDecimal::of((string) ($billed[$key] ?? 0))->toScale(2),
                'collected' => BigDecimal::of((string) ($collected[$key] ?? 0))->toScale(2),
            ];
        });
    }

    /**
     * Students who owe the most, with how long their oldest unpaid fee has been waiting.
     *
     * @return Collection<int, array{student: Student, balance: BigDecimal, oldest_due: Carbon}>
     */
    public function topDebtors(int $limit): Collection
    {
        $rows = Charge::query()
            ->whereNull('waived_at')
            ->whereColumn('paid_amount', '<', 'amount')
            ->groupBy('student_id')
            ->toBase()
            ->selectRaw('student_id, sum(amount - paid_amount) as balance, min(coalesce(period, date(created_at))) as oldest_due')
            ->orderByDesc('balance')
            ->limit($limit)
            ->get();

        $students = Student::query()->whereKey($rows->pluck('student_id'))->with(['profile', 'guardians:id,name,phone'])->get()->keyBy('id');

        return $rows
            ->filter(fn (object $row): bool => $students->has($row->student_id))
            ->map(fn (object $row): array => [
                'student' => $students[$row->student_id],
                'balance' => BigDecimal::of((string) $row->balance)->toScale(2),
                'oldest_due' => Carbon::parse($row->oldest_due),
            ])
            ->values();
    }
}
