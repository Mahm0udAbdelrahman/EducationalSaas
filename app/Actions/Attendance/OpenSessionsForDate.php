<?php

namespace App\Actions\Attendance;

use App\Enums\Weekday;
use App\Models\ClassSession;
use App\Models\GroupSchedule;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Creates the sessions that active groups hold on a date, from their weekly schedules.
 * Safe to call repeatedly: each slot gets one session per date.
 */
class OpenSessionsForDate
{
    /**
     * @param  list<int>|null  $studyGroupIds  Limit to these groups, or null for every active group.
     */
    public function handle(CarbonInterface $date, ?array $studyGroupIds = null): void
    {
        GroupSchedule::query()
            ->where('day_of_week', Weekday::from($date->dayOfWeek))
            ->whereHas('studyGroup', fn (Builder $query) => $query->active())
            ->when($studyGroupIds !== null, fn (Builder $query) => $query->whereIn('study_group_id', $studyGroupIds))
            ->get()
            ->each(fn (GroupSchedule $schedule) => ClassSession::query()->createOrFirst(
                ['group_schedule_id' => $schedule->id, 'date' => $date->toDateString()],
                [
                    'study_group_id' => $schedule->study_group_id,
                    'room_id' => $schedule->room_id,
                    'starts_at' => $schedule->starts_at,
                    'ends_at' => $schedule->ends_at,
                ],
            ));
    }
}
