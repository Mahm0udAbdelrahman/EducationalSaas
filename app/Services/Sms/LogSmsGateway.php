<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * For local development: writes each SMS to the log instead of sending it.
 */
class LogSmsGateway implements SmsGateway
{
    public function isConfigured(): bool
    {
        return true;
    }

    public function send(string $to, string $text): string
    {
        Log::info("SMS to {$to}", ['body' => $text]);

        return 'log.'.Str::uuid();
    }
}
