<?php

namespace App\Actions\Exams;

use App\Exceptions\ExamUnavailable;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;

/**
 * Opens an online exam for a student, starting their clock. Opening it again returns the same attempt,
 * so refreshing the page never resets the timer.
 */
class StartExamAttempt
{
    /**
     * @throws ExamUnavailable
     */
    public function handle(Exam $exam, Student $student): ExamAttempt
    {
        $existing = $exam->attempts()->where('student_id', $student->getKey())->first();

        if ($existing !== null) {
            return $existing;
        }

        match (true) {
            ! $exam->candidates()->whereKey($student->getKey())->exists() => throw ExamUnavailable::notACandidate(),
            ! $exam->isOpenForAttempts() => throw ExamUnavailable::closed(),
            ! $exam->questions()->exists() => throw ExamUnavailable::closed(),
            default => null,
        };

        return $exam->attempts()->create(['student_id' => $student->getKey(), 'started_at' => now()]);
    }
}
