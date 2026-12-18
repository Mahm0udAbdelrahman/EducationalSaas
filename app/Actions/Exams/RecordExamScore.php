<?php

namespace App\Actions\Exams;

use App\Exceptions\InvalidExamScore;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use App\Models\User;
use Brick\Math\BigDecimal;

/**
 * Saves one student's score in an exam, or marks them absent from it. Entering it again corrects it.
 */
class RecordExamScore
{
    /**
     * @param  string|null  $score  Null marks the student absent.
     *
     * @throws InvalidExamScore
     */
    public function handle(Exam $exam, Student $student, ?string $score, User $recordedBy): ExamResult
    {
        if ($score !== null && (BigDecimal::of($score)->isNegative() || BigDecimal::of($score)->isGreaterThan($exam->max_score))) {
            throw InvalidExamScore::outOfRange($exam->max_score);
        }

        if (! $exam->candidates()->whereKey($student->getKey())->exists()) {
            throw InvalidExamScore::notEnrolled();
        }

        return ExamResult::query()->updateOrCreate(
            ['exam_id' => $exam->getKey(), 'student_id' => $student->getKey()],
            ['score' => $score, 'was_absent' => $score === null, 'recorded_by' => $recordedBy->getKey()],
        );
    }
}
