<?php

namespace App\Exceptions;

use RuntimeException;

class PlanLimitReached extends RuntimeException
{
    public static function students(int $limit): self
    {
        return new self(__('Your plan allows up to :limit students. Upgrade the plan to add more.', ['limit' => $limit]));
    }

    public static function staff(int $limit): self
    {
        return new self(__('Your plan allows up to :limit staff members. Upgrade the plan to add more.', ['limit' => $limit]));
    }
}
