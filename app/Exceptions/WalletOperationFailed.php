<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A wallet action the student can fix themselves; the message is safe to show them.
 */
class WalletOperationFailed extends RuntimeException
{
    public static function invalidCode(): self
    {
        return new self(__('This code is not valid.'));
    }

    public static function codeUsed(): self
    {
        return new self(__('This code has already been used.'));
    }

    public static function codeExpired(): self
    {
        return new self(__('This code has expired.'));
    }

    public static function insufficientBalance(string $needed): self
    {
        return new self(__('Your wallet does not have enough balance. You need :amount EGP more.', ['amount' => $needed]));
    }

    public static function alreadyPurchased(): self
    {
        return new self(__('You already have this course.'));
    }

    public static function courseUnavailable(): self
    {
        return new self(__('This course is not available.'));
    }
}
