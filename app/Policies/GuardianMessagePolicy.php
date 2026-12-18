<?php

namespace App\Policies;

use App\Enums\GuardianMessageStatus;
use App\Enums\Permission;
use App\Models\GuardianMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * The message log is a record of what parents were told: it is read, and failed messages resent, never edited.
 */
class GuardianMessagePolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageStudents;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function resend(User $user, GuardianMessage $guardianMessage): bool
    {
        return $this->allows($user) && $guardianMessage->status === GuardianMessageStatus::Failed;
    }
}
