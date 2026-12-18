<?php

namespace App\Models;

use Database\Factories\ExamResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One student's score in one exam. A student who missed the exam has no score and is not ranked.
 *
 * @property string|null $score
 * @property bool $was_absent
 */
#[Fillable(['exam_id', 'student_id', 'score', 'was_absent', 'recorded_by'])]
class ExamResult extends Model
{
    /** @use HasFactory<ExamResultFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Exam, $this>
     */
    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * The score as a percentage of the exam's maximum.
     */
    public function percentage(): ?float
    {
        if ($this->score === null || (float) $this->exam->max_score <= 0) {
            return null;
        }

        return round((float) $this->score / (float) $this->exam->max_score * 100, 1);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'decimal:2',
            'was_absent' => 'boolean',
        ];
    }
}
