<?php

namespace App\Models;

use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * An exam for one group, or for the buyers of one online course. Paper exams get their scores
 * typed in; online exams are multiple choice and grade themselves. Results are then published to parents.
 *
 * @property bool $is_online
 * @property Carbon|null $opens_at
 * @property Carbon|null $closes_at
 * @property int|null $duration_minutes
 * @property Carbon $held_on
 * @property string $max_score
 * @property Carbon|null $published_at
 */
#[Fillable(['study_group_id', 'course_id', 'title', 'held_on', 'max_score', 'is_online', 'opens_at', 'closes_at', 'duration_minutes', 'published_at'])]
class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<StudyGroup, $this>
     */
    public function studyGroup(): BelongsTo
    {
        return $this->belongsTo(StudyGroup::class);
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<ExamQuestion, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(ExamQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * The students who sit this exam: the group's members, or those holding a current purchase of the course.
     *
     * @return Builder<Student>
     */
    public function candidates(): Builder
    {
        return match (true) {
            $this->course_id !== null => Student::query()->whereIn('users.id', CoursePurchase::query()
                ->where('course_id', $this->course_id)
                ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->select('student_id')),
            default => Student::query()->whereIn('users.id', Enrollment::query()->where('study_group_id', $this->study_group_id)->select('student_id')),
        };
    }

    /**
     * The group or course name, for lists.
     */
    public function audienceName(): string
    {
        return $this->studyGroup?->name ?? $this->course?->title ?? '—';
    }

    public function isOpenForAttempts(): bool
    {
        return $this->is_online
            && ($this->opens_at === null || $this->opens_at->isPast())
            && ($this->closes_at === null || $this->closes_at->isFuture());
    }

    /**
     * @return HasMany<ExamResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(ExamResult::class);
    }

    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }

    /**
     * Each graded student's place in the group, best score first. Equal scores share a place
     * and the next place skips accordingly (1, 2, 2, 4), as schools rank.
     *
     * @return Collection<int, int> Ranks keyed by student id.
     */
    public function ranks(): Collection
    {
        $scores = $this->results()->whereNotNull('score')->orderByDesc('score')->pluck('score', 'student_id');

        $ranks = collect();
        $previousScore = null;
        $previousRank = 0;

        foreach ($scores->values() as $position => $score) {
            $rank = $score === $previousScore ? $previousRank : $position + 1;
            $ranks[$scores->keys()[$position]] = $rank;
            [$previousScore, $previousRank] = [$score, $rank];
        }

        return $ranks;
    }

    public function averageScore(): ?float
    {
        $average = $this->results()->whereNotNull('score')->avg('score');

        return $average === null ? null : round((float) $average, 2);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_on' => 'date',
            'max_score' => 'decimal:2',
            'published_at' => 'datetime',
            'is_online' => 'boolean',
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }
}
