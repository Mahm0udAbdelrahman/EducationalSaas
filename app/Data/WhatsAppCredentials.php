<?php

namespace App\Data;

use App\Models\Tenant;

/**
 * The WhatsApp Business number a platform sends from: its own when connected, otherwise the shared one.
 */
final readonly class WhatsAppCredentials
{
    public function __construct(
        public string $phoneNumberId,
        public string $accessToken,
        public bool $isTenantOwn,
    ) {}

    public static function forTenant(Tenant $tenant): ?self
    {
        if (filled($tenant->whatsapp_phone_number_id) && filled($tenant->whatsAppAccessToken())) {
            return new self($tenant->whatsapp_phone_number_id, $tenant->whatsAppAccessToken(), isTenantOwn: true);
        }

        $phoneNumberId = config('services.whatsapp.phone_number_id');
        $accessToken = config('services.whatsapp.access_token');

        return filled($phoneNumberId) && filled($accessToken)
            ? new self($phoneNumberId, $accessToken, isTenantOwn: false)
            : null;
    }
}
