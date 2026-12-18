<?php

namespace App\Actions\Exams;

use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\ExamResult;
use Brick\Math\BigDecimal;
use Illuminate\Support\Facades\DB;

/**
 * Grades an online exam and records the score like any paper exam, so ranks, reports and parent messages
 * all work the same. Answers that arrive after the time limit (plus a short allowance for slow connections)
 * are not counted.
 */
class SubmitExamAttempt
{
    private const int LATE_ALLOWANCE_SECONDS = 120;

    /**
     * @param  array<int|string, int|string>  $answers  Chosen option index keyed by question id.
     */
    public function handle(ExamAttempt $attempt, array $answers): ExamAttempt
    {
        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        $deadline = $attempt->deadline();

        if ($deadline !== null && now()->greaterThan($deadline->copy()->addSeconds(self::LATE_ALLOWANCE_SECONDS))) {
            $answers = [];
        }

        $questions = $attempt->exam->questions()->get();
        $answers = collect($answers)
            ->only($questions->modelKeys())
            ->map(fn (int|string $option): int => (int) $option)
            ->all();

        $score = $questions->reduce(
            fn (BigDecimal $total, ExamQuestion $question): BigDecimal => ($answers[$question->getKey()] ?? null) === $question->correct_option
                ? $total->plus($question->marks)
                : $total,
            BigDecimal::zero(),
        );

        return DB::transaction(function () use ($attempt, $answers, $score): ExamAttempt {
            $attempt->update(['answers' => $answers, 'score' => (string) $score, 'submitted_at' => now()]);

            ExamResult::query()->updateOrCreate(
                ['exam_id' => $attempt->exam_id, 'student_id' => $attempt->student_id],
                ['score' => (string) $score, 'was_absent' => false],
            );

            return $attempt;
        });
    }
}
