<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Exam;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Published exams have already reached parents, so they can no longer be deleted.
 */
class ExamPolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageExams;
    }

    /**
     * @param  Exam  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user) && ! $model->isPublished();
    }

    public function publish(User $user, Exam $exam): bool
    {
        return $this->allows($user) && ! $exam->isPublished();
    }
}
