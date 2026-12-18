<?php

namespace App\Services\Sms;

use App\Exceptions\SmsDeliveryFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * SMS Misr (smsmisr.com), sending under the platform's registered sender name.
 */
class SmsMisrGateway implements SmsGateway
{
    private const string ENDPOINT = 'https://smsmisr.com/api/SMS/';

    private const string SUCCESS = '1901';

    /**
     * Codes after which the same request may succeed later.
     *
     * @var list<string>
     */
    private const array TEMPORARY_CODES = ['1906', '1907'];

    private const int ARABIC = 2;

    public function isConfigured(): bool
    {
        return filled(config('services.sms.username')) && filled(config('services.sms.password')) && filled(config('services.sms.sender'));
    }

    public function send(string $to, string $text): string
    {
        if (! $this->isConfigured()) {
            throw SmsDeliveryFailed::notConfigured();
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->timeout(15)
                ->post(self::ENDPOINT, [
                    'environment' => config('services.sms.sandbox') ? 2 : 1,
                    'username' => config('services.sms.username'),
                    'password' => config('services.sms.password'),
                    'sender' => config('services.sms.sender'),
                    'mobile' => $to,
                    'language' => self::ARABIC,
                    'message' => $text,
                ]);
        } catch (ConnectionException $exception) {
            throw new SmsDeliveryFailed($exception->getMessage(), isTemporary: true);
        }

        $code = (string) $response->json('code');

        if ($response->failed() || $code !== self::SUCCESS) {
            throw new SmsDeliveryFailed(
                "SMS Misr {$code}: ".($this->describe($code) ?? "HTTP {$response->status()}"),
                isTemporary: $response->serverError() || in_array($code, self::TEMPORARY_CODES, true),
            );
        }

        return (string) $response->json('SMSID');
    }

    private function describe(string $code): ?string
    {
        return match ($code) {
            '1902' => 'invalid request',
            '1903' => 'invalid username or password',
            '1904' => 'invalid sender',
            '1905' => 'invalid mobile number',
            '1906' => 'insufficient credit',
            '1907' => 'server under maintenance',
            '1909' => 'invalid message',
            '1911' => 'message too long',
            default => null,
        };
    }
}
