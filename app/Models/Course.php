<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An online course of recorded lessons that students buy from their wallet.
 *
 * @property string $price
 * @property int|null $access_days How long a purchase lasts; null for as long as the course exists.
 */
#[Fillable(['title', 'description', 'stage_id', 'teacher_id', 'price', 'access_days', 'is_published'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    /**
     * @return HasMany<Lesson, $this>
     */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<CoursePurchase, $this>
     */
    public function purchases(): HasMany
    {
        return $this->hasMany(CoursePurchase::class);
    }

    /**
     * @return HasMany<Exam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function isFree(): bool
    {
        return (float) $this->price <= 0;
    }

    public function activePurchaseOf(Student $student): ?CoursePurchase
    {
        return $this->purchases()
            ->where('student_id', $student->getKey())
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->first();
    }

    /**
     * Published courses a student can see: those for their stage and those for every stage.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function offeredTo(Builder $query, Student $student): void
    {
        $query->where('is_published', true)
            ->where(fn (Builder $query) => $query->whereNull('stage_id')->orWhere('stage_id', $student->profile?->stage_id));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_published' => 'boolean',
        ];
    }
}
