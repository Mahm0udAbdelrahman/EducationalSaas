<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\RechargeCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Codes are money: they are generated in batches, never edited, and only unused ones may be deleted.
 */
class RechargeCodePolicy extends PermissionPolicy
{
    protected function permission(): Permission
    {
        return Permission::ManageFinances;
    }

    public function update(User $user, Model $model): bool
    {
        return false;
    }

    /**
     * @param  RechargeCode  $model
     */
    public function delete(User $user, Model $model): bool
    {
        return $this->allows($user) && ! $model->isRedeemed();
    }
}
