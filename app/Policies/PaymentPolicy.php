<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Payment;
use App\Models\User;

/**
 * Receipts are never edited or deleted; a wrong one is voided, which only finance managers may do.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::CollectPayments) || $user->hasPermission(Permission::ManageFinances);
    }

    /**
     * Parents and students may open their own receipts from the portal.
     */
    public function view(User $user, Payment $payment): bool
    {
        return $this->viewAny($user) || $user->follows($payment->student);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission(Permission::CollectPayments);
    }

    public function void(User $user, Payment $payment): bool
    {
        return $user->hasPermission(Permission::ManageFinances) && ! $payment->isVoided();
    }

    public function update(User $user, Payment $payment): bool
    {
        return false;
    }

    public function delete(User $user, Payment $payment): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
