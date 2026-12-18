<?php

namespace App\Exceptions;

use RuntimeException;

class LoginCodeNotDelivered extends RuntimeException
{
    public static function noChannel(): self
    {
        return new self(__('We could not send the code right now. Please contact the center.'));
    }
}
