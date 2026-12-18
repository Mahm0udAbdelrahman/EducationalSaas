<?php

namespace App\Models;

use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A classroom of the center, used to detect double-booked time slots.
 */
#[Fillable(['name', 'capacity'])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    /**
     * @return HasMany<GroupSchedule, $this>
     */
    public function schedules(): HasMany
    {
        return $this->hasMany(GroupSchedule::class);
    }
}
