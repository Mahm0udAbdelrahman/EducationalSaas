<?php

namespace App\Actions\Groups;

use App\Data\ScheduleSlot;
use App\Models\GroupSchedule;
use Illuminate\Database\Eloquent\Builder;

/**
 * Finds why a group's weekly slots cannot be saved: invalid time ranges, slots that overlap
 * each other, a room that is already booked, or a teacher who is already teaching elsewhere.
 */
class FindScheduleConflicts
{
    /**
     * @param  list<ScheduleSlot>  $slots
     * @return list<string> Human-readable conflicts; empty when the schedule is valid.
     */
    public function handle(array $slots, ?int $teacherId, ?int $ignoredGroupId = null): array
    {
        $conflicts = [];

        foreach ($slots as $index => $slot) {
            if ($slot->endsAt <= $slot->startsAt) {
                $conflicts[] = __(':slot ends before it starts.', ['slot' => $slot->label()]);

                continue;
            }

            foreach (array_slice($slots, $index + 1) as $otherSlot) {
                if ($slot->overlaps($otherSlot)) {
                    $conflicts[] = __(':slot overlaps :other in the same group.', ['slot' => $slot->label(), 'other' => $otherSlot->label()]);
                }
            }

            array_push($conflicts, ...$this->bookedElsewhere($slot, $teacherId, $ignoredGroupId));
        }

        return $conflicts;
    }

    /**
     * @return list<string>
     */
    private function bookedElsewhere(ScheduleSlot $slot, ?int $teacherId, ?int $ignoredGroupId): array
    {
        if ($slot->roomId === null && $teacherId === null) {
            return [];
        }

        return GroupSchedule::query()
            ->overlapping($slot->day, $slot->startsAt, $slot->endsAt)
            ->when($ignoredGroupId, fn (Builder $query) => $query->whereNot('study_group_id', $ignoredGroupId))
            ->where(fn (Builder $query) => $query
                ->when($slot->roomId, fn (Builder $query) => $query->orWhere('room_id', $slot->roomId))
                ->when($teacherId, fn (Builder $query) => $query->orWhereRelation('studyGroup', 'teacher_id', $teacherId)))
            ->with(['studyGroup:id,name,teacher_id', 'room:id,name'])
            ->get()
            ->map(fn (GroupSchedule $booked): string => $slot->roomId !== null && $booked->room_id === $slot->roomId
                ? __(':slot: room :room is booked by group :group.', ['slot' => $slot->label(), 'room' => $booked->room->name, 'group' => $booked->studyGroup->name])
                : __(':slot: the teacher is teaching group :group at that time.', ['slot' => $slot->label(), 'group' => $booked->studyGroup->name]))
            ->values()
            ->all();
    }
}
