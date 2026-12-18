<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Grants every ability on a model to staff holding one permission.
 * Subclasses narrow individual abilities where a record needs protecting.
 */
abstract class PermissionPolicy
{
    abstract protected function permission(): Permission;

    public function viewAny(User $user): bool
    {
        return $this->allows($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    public function create(User $user): bool
    {
        return $this->allows($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    protected function allows(User $user): bool
    {
        return $user->hasPermission($this->permission());
    }
}
