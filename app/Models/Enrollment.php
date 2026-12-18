<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * A student's membership in a study group.
 */
class Enrollment extends Pivot
{
    public $incrementing = true;

    protected $table = 'enrollments';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enrolled_at' => 'date',
            'discount_percentage' => 'integer',
        ];
    }
}
