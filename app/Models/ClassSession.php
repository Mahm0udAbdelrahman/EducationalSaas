<?php

namespace App\Models;

use App\Enums\SessionStatus;
use Carbon\CarbonInterface;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One actual meeting of a study group on a specific date, where attendance is taken.
 * Usually generated from a weekly schedule slot; extra sessions have no slot.
 *
 * @property Carbon $date
 * @property string $starts_at H:i:s
 * @property string $ends_at H:i:s
 * @property SessionStatus $status
 */
#[Fillable(['study_group_id', 'group_schedule_id', 'room_id', 'date', 'starts_at', 'ends_at', 'status', 'closed_at'])]
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    /**
     * @return BelongsTo<GroupSchedule, $this>
     */
    public function schedule(): BelongsTo
    {
        return $this->belongsTo(GroupSchedule::class, 'group_schedule_id');
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function startsAt(): Carbon
    {
        return $this->date->copy()->setTimeFromTimeString($this->starts_at);
    }

    public function endsAt(): Carbon
    {
        return $this->date->copy()->setTimeFromTimeString($this->ends_at);
    }

    public function isOpen(): bool
    {
        return $this->status === SessionStatus::Scheduled;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onDate(Builder $query, CarbonInterface $date): void
    {
        $query->whereDate('date', $date->toDateString());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', SessionStatus::Scheduled);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'status' => SessionStatus::class,
            'closed_at' => 'datetime',
        ];
    }
}
