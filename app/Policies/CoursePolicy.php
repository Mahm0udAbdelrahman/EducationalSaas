<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Courses that students have bought cannot be deleted; unpublish them instead.
 */
class CoursePolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageCourses;
    }

    /**
     * @param  Course  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user) && ! $model->purchases()->exists();
    }
}
