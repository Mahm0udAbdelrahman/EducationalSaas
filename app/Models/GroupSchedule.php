<?php

namespace App\Models;

use App\Enums\Weekday;
use Database\Factories\GroupScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One weekly time slot of a study group.
 *
 * @property Weekday $day_of_week
 * @property string $starts_at H:i:s
 * @property string $ends_at H:i:s
 */
#[Fillable(['study_group_id', 'room_id', 'day_of_week', 'starts_at', 'ends_at'])]
class GroupSchedule extends Model
{
    /** @use HasFactory<GroupScheduleFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Slots on the same day whose time range intersects the given one; touching edges do not overlap.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, Weekday $day, string $startsAt, string $endsAt): void
    {
        $query->where('day_of_week', $day)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => Weekday::class,
        ];
    }
}
