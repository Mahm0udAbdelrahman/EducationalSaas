<?php

namespace App\Models;

use Database\Factories\StudentProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * School details of a student. The code is printed on the student card and used for attendance.
 */
#[Fillable(['user_id', 'stage_id', 'code', 'school', 'notes'])]
class StudentProfile extends Model
{
    /** @use HasFactory<StudentProfileFactory> */
    use HasFactory;

    private const int FIRST_CODE = 1001;

    protected static function booted(): void
    {
        static::creating(function (self $profile): void {
            $profile->code ??= (string) self::nextCode();
        });
    }

    public static function nextCode(): int
    {
        $highestCode = self::query()->max(self::query()->raw('CAST(code AS UNSIGNED)'));

        return max(self::FIRST_CODE, (int) $highestCode + 1);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'user_id');
    }

    /**
     * @return BelongsTo<Stage, $this>
     */
    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }
}
