<?php

namespace App\Actions\Finance;

use App\Models\Charge;
use App\Models\User;

/**
 * Forgives what is left of a charge, such as the month a student left in. Money already paid on it stays paid.
 */
class WaiveCharge
{
    public function handle(Charge $charge, User $waivedBy): void
    {
        if ($charge->waived_at !== null) {
            return;
        }

        $charge->update(['waived_at' => now(), 'waived_by' => $waivedBy->id]);
    }
}
