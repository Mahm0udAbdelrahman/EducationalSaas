<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;

/**
 * Staff management inside a tenant. The owner account is never edited or removed from here:
 * owners manage their own account from the profile page.
 */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::ManageStaff);
    }

    public function view(User $user, User $model): bool
    {
        return $user->hasPermission(Permission::ManageStaff) && $model->role->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageStaff);
    }

    public function update(User $user, User $model): bool
    {
        return $this->canManage($user, $model);
    }

    /**
     * Groups reference their teacher, so a teacher with groups must be reassigned first.
     */
    public function delete(User $user, User $model): bool
    {
        return $this->canManage($user, $model)
            && $user->isNot($model)
            && $model->taughtGroups()->doesntExist();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    private function canManage(User $user, User $model): bool
    {
        return $user->hasPermission(Permission::ManageStaff)
            && $model->role->isStaff()
            && ! $model->isOwner();
    }
}
