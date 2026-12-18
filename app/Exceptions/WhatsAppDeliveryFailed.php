<?php

namespace App\Exceptions;

use RuntimeException;

class WhatsAppDeliveryFailed extends RuntimeException
{
    /**
     * @param  bool  $isTemporary  Whether trying again later may succeed (rate limits, outages).
     */
    public function __construct(string $message, public readonly bool $isTemporary = false)
    {
        parent::__construct($message);
    }

    public static function notConnected(): self
    {
        return new self(__('WhatsApp is not connected.'));
    }
}
