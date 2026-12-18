<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StudyGroupPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageGroups;
    }

    /**
     * A group with enrolled students is deactivated instead, so their history is kept.
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user) && $model->students()->doesntExist();
    }
}
