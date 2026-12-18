<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StudentPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageStudents;
    }

    /**
     * A student with charges or receipts is part of the financial record and cannot be removed.
     *
     * @param  Student  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user)
            && $model->charges()->doesntExist()
            && $model->payments()->doesntExist();
    }
}
