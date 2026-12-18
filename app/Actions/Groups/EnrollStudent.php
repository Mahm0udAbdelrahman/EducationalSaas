<?php

namespace App\Actions\Groups;

use App\Exceptions\GroupIsFull;
use App\Models\Student;
use App\Models\StudyGroup;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class EnrollStudent
{
    /**
     * Enroll the student unless they already are. The group row is locked so two
     * staff members cannot fill the last seat at the same moment.
     *
     * @throws GroupIsFull
     */
    public function handle(StudyGroup $group, Student $student, ?CarbonInterface $enrolledAt = null): void
    {
        DB::transaction(function () use ($group, $student, $enrolledAt): void {
            $lockedGroup = StudyGroup::query()->lockForUpdate()->findOrFail($group->getKey());

            if ($lockedGroup->students()->whereKey($student->getKey())->exists()) {
                return;
            }

            throw_if($lockedGroup->isFull(), GroupIsFull::for($lockedGroup));

            $lockedGroup->students()->attach($student, ['enrolled_at' => $enrolledAt ?? now()]);
        });
    }
}
