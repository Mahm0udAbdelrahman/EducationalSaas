<?php

namespace App\Data;

use App\Models\Student;
use Brick\Math\BigDecimal;
use Carbon\CarbonInterface;

/**
 * Everything a parent wants to know about one student over a period: attendance, grades and money.
 */
final readonly class StudentReport
{
    /**
     * @param  list<array{group: string, teacher: ?string, attended: int, absent: int, late: int, total: int, rate: ?int}>  $attendance
     * @param  list<array{date: CarbonInterface, exam: string, group: string, score: ?float, max: float, percentage: ?float, rank: ?int, ranked: int, was_absent: bool}>  $exams
     */
    public function __construct(
        public Student $student,
        public CarbonInterface $from,
        public CarbonInterface $until,
        public array $attendance,
        public array $exams,
        public BigDecimal $balance,
    ) {}

    public function overallAttendanceRate(): ?int
    {
        $total = array_sum(array_column($this->attendance, 'total'));

        return $total === 0 ? null : (int) round(array_sum(array_column($this->attendance, 'attended')) / $total * 100);
    }

    public function averagePercentage(): ?float
    {
        $percentages = array_filter(array_column($this->exams, 'percentage'), fn (?float $percentage): bool => $percentage !== null);

        return $percentages === [] ? null : round(array_sum($percentages) / count($percentages), 1);
    }
}
