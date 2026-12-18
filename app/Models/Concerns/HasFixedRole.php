<?php

namespace App\Models\Concerns;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;

/**
 * For User subclasses that always carry one role (students, guardians):
 * queries see only that role and new records get it automatically.
 */
trait HasFixedRole
{
    abstract public static function fixedRole(): UserRole;

    public static function bootHasFixedRole(): void
    {
        static::addGlobalScope('role', fn (Builder $query) => $query->where('role', static::fixedRole()));

        static::creating(function (self $user): void {
            $user->role = static::fixedRole();
        });
    }

    public function getTable(): string
    {
        return 'users';
    }

    public function getForeignKey(): string
    {
        return 'user_id';
    }
}
