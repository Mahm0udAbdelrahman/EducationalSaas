<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\HasFixedRole;
use Database\Factories\GuardianFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A parent or relative who follows one or more students.
 */
#[UseFactory(GuardianFactory::class)]
class Guardian extends User
{
    use HasFixedRole;

    public static function fixedRole(): UserRole
    {
        return UserRole::Guardian;
    }

    /**
     * @return BelongsToMany<Student, $this>
     */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'guardian_student', 'guardian_id', 'student_id')
            ->withPivot('relationship')
            ->withTimestamps();
    }
}
