<?php

namespace App\Actions\Groups;

use App\Exceptions\GroupIsFull;
use App\Models\Student;
use App\Models\StudyGroup;
use Illuminate\Support\Facades\DB;

class TransferStudent
{
    public function __construct(private readonly EnrollStudent $enrollStudent) {}

    /**
     * Move the student into the target group, leaving the source group only once the new seat is secured.
     *
     * @throws GroupIsFull
     */
    public function handle(Student $student, StudyGroup $from, StudyGroup $to): void
    {
        DB::transaction(function () use ($student, $from, $to): void {
            $this->enrollStudent->handle($to, $student);

            $from->students()->detach($student);
        });
    }
}
