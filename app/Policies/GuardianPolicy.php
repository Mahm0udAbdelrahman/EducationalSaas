<?php

namespace App\Policies;

use App\Enums\Permission;

class GuardianPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageStudents;
    }
}
