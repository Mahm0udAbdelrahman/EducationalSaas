<?php

namespace App\Services\Sms;

use App\Exceptions\SmsDeliveryFailed;

interface SmsGateway
{
    public function isConfigured(): bool;

    /**
     * Sends a plain text message.
     *
     * @param  string  $to  International format without the plus sign, e.g. 201012345678.
     * @return string The provider's id for the message.
     *
     * @throws SmsDeliveryFailed
     */
    public function send(string $to, string $text): string;
}
