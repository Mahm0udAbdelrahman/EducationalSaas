<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Charge;
use App\Models\User;

class ChargePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::CollectPayments) || $user->hasPermission(Permission::ManageFinances);
    }

    public function view(User $user, Charge $charge): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Generating a month's fees.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::ManageFinances);
    }

    public function waive(User $user, Charge $charge): bool
    {
        return $user->hasPermission(Permission::ManageFinances) && $charge->remaining()->isPositive();
    }

    public function update(User $user, Charge $charge): bool
    {
        return false;
    }

    public function delete(User $user, Charge $charge): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
