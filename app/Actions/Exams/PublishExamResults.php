<?php

namespace App\Actions\Exams;

use App\Actions\Messaging\NotifyGuardians;
use App\Models\Exam;
use App\Models\ExamResult;

/**
 * Locks in an exam's results and sends every graded student's score and place to their parents.
 * Absent students are not messaged: their parents already hear about absences from attendance.
 */
class PublishExamResults
{
    public function __construct(private readonly NotifyGuardians $notifyGuardians) {}

    /**
     * @return int How many parent messages were queued.
     */
    public function handle(Exam $exam): int
    {
        if ($exam->isPublished()) {
            return 0;
        }

        $exam->update(['published_at' => now()]);

        $ranks = $exam->ranks();

        return $exam->results()
            ->whereNotNull('score')
            ->with(['student', 'exam'])
            ->get()
            ->sum(fn (ExamResult $result): int => $this->notifyGuardians->examResult($result, $ranks[$result->student_id], $ranks->count()));
    }
}
