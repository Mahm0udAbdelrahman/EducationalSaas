<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubscriptionState: string implements HasColor, HasLabel
{
    /** No trial and no paid period: granted for free by the platform owner, never expires. */
    case Complimentary = 'complimentary';
    case Trial = 'trial';
    case Active = 'active';
    /** The period ended a few days ago; the platform still works so the owner has time to pay. */
    case Grace = 'grace';
    case Expired = 'expired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Complimentary => __('Complimentary'),
            self::Trial => __('Free trial'),
            self::Active => __('Subscribed'),
            self::Grace => __('Payment overdue'),
            self::Expired => __('Expired'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Complimentary => 'gray',
            self::Trial => 'info',
            self::Active => 'success',
            self::Grace => 'warning',
            self::Expired => 'danger',
        };
    }

    public function allowsAccess(): bool
    {
        return $this !== self::Expired;
    }
}
