<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\HasFixedRole;
use Brick\Math\BigDecimal;
use Database\Factories\StudentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * A user with the student role, plus its school profile, guardians and groups.
 */
#[UseFactory(StudentFactory::class)]
class Student extends User
{
    use HasFixedRole;

    public static function fixedRole(): UserRole
    {
        return UserRole::Student;
    }

    /**
     * @return HasOne<StudentProfile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(StudentProfile::class, 'user_id');
    }

    /**
     * @return BelongsToMany<Guardian, $this>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student', 'student_id', 'guardian_id')
            ->withPivot('relationship')
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<StudyGroup, $this, Enrollment>
     */
    public function studyGroups(): BelongsToMany
    {
        return $this->belongsToMany(StudyGroup::class, 'enrollments', 'student_id', 'study_group_id')
            ->using(Enrollment::class)
            ->withPivot('enrolled_at', 'discount_percentage')
            ->withTimestamps();
    }

    /**
     * @return HasMany<Attendance, $this>
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class, 'student_id');
    }

    /**
     * @return HasMany<Charge, $this>
     */
    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class, 'student_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'student_id');
    }

    /**
     * @return HasMany<ExamResult, $this>
     */
    public function examResults(): HasMany
    {
        return $this->hasMany(ExamResult::class, 'student_id');
    }

    /**
     * @return HasMany<GuardianMessage, $this>
     */
    public function guardianMessages(): HasMany
    {
        return $this->hasMany(GuardianMessage::class, 'student_id');
    }

    /**
     * @return HasMany<WalletTransaction, $this>
     */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'student_id');
    }

    /**
     * @return HasMany<CoursePurchase, $this>
     */
    public function coursePurchases(): HasMany
    {
        return $this->hasMany(CoursePurchase::class, 'student_id');
    }

    /**
     * Money in the student's online wallet, to spend on courses.
     */
    public function walletBalance(): BigDecimal
    {
        return BigDecimal::of((string) ($this->walletTransactions()->sum('amount') ?: 0))->toScale(2);
    }

    /**
     * What the student still owes across all charges that are not waived.
     */
    public function balance(): BigDecimal
    {
        return BigDecimal::of((string) ($this->charges()->whereNull('waived_at')->sum(DB::raw('amount - paid_amount')) ?: 0));
    }
}
