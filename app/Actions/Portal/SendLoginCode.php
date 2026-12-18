<?php

namespace App\Actions\Portal;

use App\Enums\GuardianMessageType;
use App\Enums\MessageChannel;
use App\Exceptions\LoginCodeNotDelivered;
use App\Exceptions\SmsDeliveryFailed;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Models\Tenant;
use App\Models\User;
use App\Rules\EgyptianPhone;
use App\Services\Sms\SmsGateway;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Sends a one-time code that signs a student or parent in to the portal: on WhatsApp, or by SMS
 * when WhatsApp cannot deliver. Only a hash of the code is kept, and it is never written to the message log.
 */
class SendLoginCode
{
    public const int DIGITS = 6;

    public const int VALID_FOR_MINUTES = 10;

    public function __construct(
        private readonly WhatsAppGateway $whatsApp,
        private readonly SmsGateway $sms,
    ) {}

    /**
     * @throws LoginCodeNotDelivered
     */
    public function handle(User $user): MessageChannel
    {
        $code = (string) random_int(10 ** (self::DIGITS - 1), 10 ** self::DIGITS - 1);

        $channel = $this->deliver($user, $code);

        $expiresAt = now()->addMinutes(self::VALID_FOR_MINUTES);

        Cache::put(self::cacheKey($user), ['hash' => Hash::make($code), 'attempts' => 0, 'expires_at' => $expiresAt->getTimestamp()], $expiresAt);

        return $channel;
    }

    public static function cacheKey(User $user): string
    {
        return sprintf('portal-login-code:%s:%d', tenancy()->tenant?->getTenantKey(), $user->getKey());
    }

    /**
     * @throws LoginCodeNotDelivered
     */
    private function deliver(User $user, string $code): MessageChannel
    {
        /** @var Tenant $tenant */
        $tenant = tenancy()->tenant;
        $phone = '2'.EgyptianPhone::normalize($user->phone);

        if ($this->whatsApp->isAvailableFor($tenant)) {
            try {
                $this->whatsApp->sendTemplate($tenant, $phone, GuardianMessageType::LoginCode, [$code]);

                return MessageChannel::WhatsApp;
            } catch (WhatsAppDeliveryFailed $exception) {
                Log::warning('Portal login code not sent on WhatsApp', ['tenant' => $tenant->getTenantKey(), 'error' => $exception->getMessage()]);
            }
        }

        if ($this->sms->isConfigured()) {
            try {
                $this->sms->send($phone, GuardianMessageType::LoginCode->render([$code]));

                return MessageChannel::Sms;
            } catch (SmsDeliveryFailed $exception) {
                Log::warning('Portal login code not sent by SMS', ['tenant' => $tenant->getTenantKey(), 'error' => $exception->getMessage()]);
            }
        }

        throw LoginCodeNotDelivered::noChannel();
    }
}
