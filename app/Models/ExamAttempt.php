<?php

namespace App\Models;

use Database\Factories\ExamAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A student's single sitting of an online exam. The clock starts when they open it.
 *
 * @property Carbon $started_at
 * @property Carbon|null $submitted_at
 * @property array<int, int>|null $answers Chosen option index keyed by question id.
 */
#[Fillable(['exam_id', 'student_id', 'started_at', 'submitted_at', 'answers', 'score'])]
class ExamAttempt extends Model
{
    /** @use HasFactory<ExamAttemptFactory> */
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

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * The time limit, or the exam's closing time if that comes first.
     */
    public function deadline(): ?Carbon
    {
        $deadlines = array_filter([
            $this->exam->duration_minutes === null ? null : $this->started_at->copy()->addMinutes($this->exam->duration_minutes),
            $this->exam->closes_at,
        ]);

        return $deadlines === [] ? null : min($deadlines);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'answers' => 'array',
            'score' => 'decimal:2',
        ];
    }
}
