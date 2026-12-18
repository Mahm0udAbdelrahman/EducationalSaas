<?php

namespace App\Models;

use App\Enums\GuardianMessageType;
use App\Enums\SubscriptionState;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * A center or an independent teacher: each one owns a separate database and its own domains.
 *
 * @property string $id
 * @property string $name
 * @property TenantType $type
 * @property TenantStatus $status
 * @property int|null $plan_id
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $subscription_ends_at End of the last paid period.
 * @property string|null $logo_path Stored in the JSON `data` column, on the `branding` disk.
 * @property string|null $primary_color Hex color, stored in the JSON `data` column.
 * @property int|null $late_after_minutes Grace period before a check-in counts as late, stored in the JSON `data` column.
 * @property list<string>|null $guardian_alerts The parent messages the platform sends, stored in the JSON `data` column.
 * @property int|null $payment_reminder_days Days between payment reminders to parents (0 turns them off), stored in the JSON `data` column.
 * @property string|null $whatsapp_phone_number_id The platform's own WhatsApp Business number id, stored in the JSON `data` column.
 * @property string|null $whatsapp_access_token Encrypted; read it with whatsAppAccessToken().
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    /** @use HasFactory<TenantFactory> */
    use HasDatabase, HasDomains, HasFactory;

    /**
     * Columns stored in real table columns; anything else goes to the JSON `data` column.
     *
     * @return list<string>
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'type',
            'status',
            'plan_id',
            'trial_ends_at',
            'subscription_ends_at',
        ];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => TenantType::class,
            'status' => TenantStatus::class,
            'trial_ends_at' => 'datetime',
            'subscription_ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }

    /**
     * When the trial or the paid period runs out, whichever is later. Null for complimentary platforms.
     */
    public function accessEndsAt(): ?Carbon
    {
        $ends = array_filter([$this->trial_ends_at, $this->subscription_ends_at]);

        return $ends === [] ? null : max($ends);
    }

    public function subscriptionState(): SubscriptionState
    {
        $endsAt = $this->accessEndsAt();

        return match (true) {
            $endsAt === null => SubscriptionState::Complimentary,
            $endsAt->isFuture() => $this->subscription_ends_at?->isFuture() ? SubscriptionState::Active : SubscriptionState::Trial,
            $endsAt->copy()->addDays(config('subscriptions.grace_days'))->isFuture() => SubscriptionState::Grace,
            default => SubscriptionState::Expired,
        };
    }

    public function isActive(): bool
    {
        return $this->status === TenantStatus::Active;
    }

    public const int DEFAULT_LATE_AFTER_MINUTES = 15;

    public function lateAfterMinutes(): int
    {
        return $this->late_after_minutes ?? self::DEFAULT_LATE_AFTER_MINUTES;
    }

    public const int DEFAULT_PAYMENT_REMINDER_DAYS = 7;

    public function paymentReminderDays(): int
    {
        return $this->payment_reminder_days ?? self::DEFAULT_PAYMENT_REMINDER_DAYS;
    }

    /**
     * @return list<GuardianMessageType>
     */
    public function enabledGuardianAlerts(): array
    {
        if ($this->guardian_alerts === null) {
            return GuardianMessageType::enabledByDefault();
        }

        return array_values(array_filter(
            array_map(GuardianMessageType::tryFrom(...), $this->guardian_alerts),
            fn (?GuardianMessageType $type): bool => $type !== null && $type !== GuardianMessageType::LoginCode,
        ));
    }

    public function sendsGuardianAlert(GuardianMessageType $type): bool
    {
        return in_array($type, $this->enabledGuardianAlerts(), strict: true);
    }

    public function whatsAppAccessToken(): ?string
    {
        return filled($this->whatsapp_access_token) ? Crypt::decryptString($this->whatsapp_access_token) : null;
    }

    public function setWhatsAppAccessToken(?string $accessToken): void
    {
        $this->whatsapp_access_token = filled($accessToken) ? Crypt::encryptString($accessToken) : null;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path === null ? null : Storage::disk('branding')->url($this->logo_path);
    }
}
