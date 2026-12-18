<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class SubjectPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageAcademics;
    }

    /**
     * Groups reference their subject, so a subject in use cannot be removed.
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user) && $model->studyGroups()->doesntExist();
    }
}
