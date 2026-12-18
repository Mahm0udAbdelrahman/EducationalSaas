<?php

namespace App\Models;

use App\Actions\Finance\ChargeAttendedSession;
use App\Enums\AttendanceStatus;
use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property AttendanceStatus $status
 */
#[Fillable(['class_session_id', 'student_id', 'status', 'checked_in_at', 'recorded_by'])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    /**
     * Per-session fees follow attendance however it was recorded: scanned, marked by hand or imported.
     */
    protected static function booted(): void
    {
        static::saved(function (self $attendance): void {
            if ($attendance->wasRecentlyCreated || $attendance->wasChanged('status')) {
                app(ChargeAttendedSession::class)->handle($attendance);
            }
        });
    }

    /**
     * @return BelongsTo<ClassSession, $this>
     */
    public function classSession(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class);
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'checked_in_at' => 'datetime',
        ];
    }
}
