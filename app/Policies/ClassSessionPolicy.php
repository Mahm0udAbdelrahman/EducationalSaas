<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ClassSessionPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::TakeAttendance;
    }

    /**
     * Teachers keep the sheets of their own groups only; assistants at the door handle every group.
     *
     * @param  ClassSession  $model
     */
    public function view(User $user, Model $model): bool
    {
        return $this->allows($user) && $this->ownsOrManages($user, $model);
    }

    /**
     * @param  ClassSession  $model
     */
    public function update(User $user, Model $model): bool
    {
        return $this->view($user, $model);
    }

    /**
     * Only an extra session nobody attended can be removed; anything else is history.
     *
     * @param  ClassSession  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->view($user, $model)
            && $model->group_schedule_id === null
            && $model->attendances()->doesntExist();
    }

    private function ownsOrManages(User $user, ClassSession $session): bool
    {
        return $user->role !== UserRole::Teacher || $session->studyGroup->teacher_id === $user->id;
    }
}
