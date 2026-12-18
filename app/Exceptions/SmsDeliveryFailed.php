<?php

namespace App\Exceptions;

use RuntimeException;

class SmsDeliveryFailed extends RuntimeException
{
    /**
     * @param  bool  $isTemporary  Whether trying again later may succeed (outages, provider maintenance).
     */
    public function __construct(string $message, public readonly bool $isTemporary = false)
    {
        parent::__construct($message);
    }

    public static function notConfigured(): self
    {
        return new self(__('SMS is not configured.'));
    }
}
