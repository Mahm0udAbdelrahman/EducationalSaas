<?php

namespace App\Services\WhatsApp;

use App\Enums\GuardianMessageType;
use App\Models\Tenant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * For local development: writes each message to the log instead of sending it.
 */
class LogGateway implements WhatsAppGateway
{
    public function isAvailableFor(Tenant $tenant): bool
    {
        return true;
    }

    public function sendTemplate(Tenant $tenant, string $to, GuardianMessageType $type, array $parameters): string
    {
        Log::info("WhatsApp to {$to} [{$type->value}]", ['tenant' => $tenant->getTenantKey(), 'body' => $type->render($parameters)]);

        return 'log.'.Str::uuid();
    }
}
