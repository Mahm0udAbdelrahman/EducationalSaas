<?php

namespace App\Services\WhatsApp;

use App\Enums\GuardianMessageType;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Models\Tenant;

interface WhatsAppGateway
{
    public function isAvailableFor(Tenant $tenant): bool;

    /**
     * Sends an approved template message.
     *
     * @param  string  $to  International format without the plus sign, e.g. 201012345678.
     * @param  list<string>  $parameters
     * @return string The provider's id for the message.
     *
     * @throws WhatsAppDeliveryFailed
     */
    public function sendTemplate(Tenant $tenant, string $to, GuardianMessageType $type, array $parameters): string;
}
