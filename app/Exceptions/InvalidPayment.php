<?php

namespace App\Exceptions;

use Brick\Math\BigDecimal;
use RuntimeException;

class InvalidPayment extends RuntimeException
{
    public static function notPositive(): self
    {
        return new self(__('The amount must be more than zero.'));
    }

    public static function exceedsBalance(BigDecimal $outstanding): self
    {
        return new self(__('The amount is more than the :amount EGP due.', ['amount' => $outstanding]));
    }

    public static function nothingDue(): self
    {
        return new self(__('Nothing is due on the chosen charges.'));
    }
}
