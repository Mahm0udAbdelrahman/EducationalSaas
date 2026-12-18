<?php

namespace App\Policies;

use App\Enums\Permission;

class RoomPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageAcademics;
    }
}
