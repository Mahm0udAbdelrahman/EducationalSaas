<?php

namespace App\Jobs;

use App\Enums\GuardianMessageStatus;
use App\Enums\MessageChannel;
use App\Exceptions\SmsDeliveryFailed;
use App\Exceptions\WhatsAppDeliveryFailed;
use App\Models\GuardianMessage;
use App\Models\Tenant;
use App\Services\Sms\SmsGateway;
use App\Services\WhatsApp\WhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

/**
 * Delivers one logged message, on WhatsApp first. When WhatsApp rejects it for good (the number has
 * no WhatsApp, the template is missing) or is not connected, the same text goes out as an SMS.
 * Rate limits and outages are retried later; a final failure is recorded on the message for the staff to see.
 */
#[Tries(4)]
class SendGuardianMessage implements ShouldQueue
{
    use Queueable;

    /**
     * Seconds to wait before each retry of a temporary failure.
     *
     * @var list<int>
     */
    private const array RETRY_DELAYS = [60, 300, 900];

    public function __construct(public GuardianMessage $message) {}

    public function handle(WhatsAppGateway $whatsApp, SmsGateway $sms): void
    {
        if ($this->message->status === GuardianMessageStatus::Sent) {
            return;
        }

        /** @var Tenant $tenant */
        $tenant = tenancy()->tenant;
        $whatsAppError = null;

        if ($this->message->channel === MessageChannel::WhatsApp && $whatsApp->isAvailableFor($tenant)) {
            try {
                $this->message->markSent($whatsApp->sendTemplate($tenant, $this->message->phone, $this->message->type, $this->message->parameters));

                return;
            } catch (WhatsAppDeliveryFailed $exception) {
                if ($exception->isTemporary && $this->retryLater($exception->getMessage())) {
                    return;
                }

                $whatsAppError = $exception->getMessage();
            }
        }

        if (! $sms->isConfigured()) {
            $this->message->markFailed($whatsAppError ?? __('WhatsApp is not connected.'));

            return;
        }

        try {
            $this->message->update(['channel' => MessageChannel::Sms]);
            $this->message->markSent($sms->send($this->message->phone, $this->message->body), MessageChannel::Sms);
        } catch (SmsDeliveryFailed $exception) {
            $error = implode(' — ', array_filter([$whatsAppError, $exception->getMessage()]));

            if (! ($exception->isTemporary && $this->retryLater($error))) {
                $this->message->markFailed($error);
            }
        }
    }

    public function failed(?Throwable $exception): void
    {
        $this->message->markFailed($exception?->getMessage() ?? __('Sending failed.'));
    }

    private function retryLater(string $error): bool
    {
        if ($this->attempts() > count(self::RETRY_DELAYS)) {
            return false;
        }

        $this->message->update(['error' => $error]);
        $this->release(self::RETRY_DELAYS[$this->attempts() - 1]);

        return true;
    }
}
