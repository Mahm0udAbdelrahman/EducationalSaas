<?php

namespace App\Models;

use App\Enums\BillingCycle;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Database\Factories\StudyGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A class a teacher gives to students of one stage in one subject, on a weekly schedule.
 *
 * @property BillingCycle $billing_cycle
 * @property int $center_share_percentage Share of the revenue kept by the center; the rest goes to the teacher.
 */
#[Fillable([
    'name', 'teacher_id', 'subject_id', 'stage_id', 'capacity',
    'billing_cycle', 'price', 'center_share_percentage', 'is_active',
])]
class StudyGroup extends Model
{
    /** @use HasFactory<StudyGroupFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return HasMany<GroupSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(GroupSchedule::class);
    }

    /**
     * @return BelongsToMany<Student, $this, Enrollment>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments', 'study_group_id', 'student_id')
            ->using(Enrollment::class)
            ->withPivot('enrolled_at', 'discount_percentage')
            ->withTimestamps();
    }

    /**
     * @return HasMany<ClassSession, $this>
     */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    /**
     * @return HasMany<Exam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /**
     * The fee for one student after their enrollment discount, rounded to the piaster.
     */
    public function priceAfterDiscount(int $discountPercentage): BigDecimal
    {
        return BigDecimal::of($this->price)
            ->multipliedBy(100 - $discountPercentage)
            ->dividedBy(100, 2, RoundingMode::HalfUp);
    }

    public function isFull(): bool
    {
        if ($this->capacity === null) {
            return false;
        }

        return ($this->students_count ?? $this->students()->count()) >= $this->capacity;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'billing_cycle' => BillingCycle::class,
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
