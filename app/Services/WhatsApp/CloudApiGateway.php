<?php

namespace App\Services\WhatsApp;

use App\Data\WhatsAppCredentials;
use App\Enums\GuardianMessageType;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Models\Tenant;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Meta's official WhatsApp Business Cloud API. Messages a parent did not start must use approved templates.
 */
class CloudApiGateway implements WhatsAppGateway
{
    public function isAvailableFor(Tenant $tenant): bool
    {
        return WhatsAppCredentials::forTenant($tenant) !== null;
    }

    public function sendTemplate(Tenant $tenant, string $to, GuardianMessageType $type, array $parameters): string
    {
        $credentials = WhatsAppCredentials::forTenant($tenant) ?? throw WhatsAppDeliveryFailed::notConnected();

        try {
            $response = Http::withToken($credentials->accessToken)
                ->acceptJson()
                ->timeout(15)
                ->post($this->endpoint($credentials), [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => $type->value,
                        'language' => ['code' => config('services.whatsapp.template_language')],
                        'components' => $this->components($type, $parameters),
                    ],
                ]);
        } catch (ConnectionException $exception) {
            throw new WhatsAppDeliveryFailed($exception->getMessage(), isTemporary: true);
        }

        if ($response->failed()) {
            throw new WhatsAppDeliveryFailed(
                $response->json('error.message') ?? "HTTP {$response->status()}",
                isTemporary: $response->serverError() || $response->status() === 429,
            );
        }

        return $response->json('messages.0.id') ?? '';
    }

    /**
     * Authentication templates repeat the code in their copy-code button.
     *
     * @param  list<string>  $parameters
     * @return list<array<string, mixed>>
     */
    private function components(GuardianMessageType $type, array $parameters): array
    {
        $components = [[
            'type' => 'body',
            'parameters' => array_map(fn (string $text): array => ['type' => 'text', 'text' => $text], $parameters),
        ]];

        if ($type === GuardianMessageType::LoginCode) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => '0',
                'parameters' => [['type' => 'text', 'text' => $parameters[0]]],
            ];
        }

        return $components;
    }

    private function endpoint(WhatsAppCredentials $credentials): string
    {
        return sprintf('https://graph.facebook.com/%s/%s/messages', config('services.whatsapp.graph_version'), $credentials->phoneNumberId);
    }
}
