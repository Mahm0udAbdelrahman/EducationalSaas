<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * How a message reached the parent. WhatsApp is tried first; SMS takes over when WhatsApp cannot deliver.
 */
enum MessageChannel: string implements HasColor, HasIcon, HasLabel
{
    case WhatsApp = 'whatsapp';
    case Sms = 'sms';

    public function getLabel(): string
    {
        return match ($this) {
            self::WhatsApp => __('WhatsApp'),
            self::Sms => __('SMS'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::WhatsApp => 'success',
            self::Sms => 'info',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::WhatsApp => Heroicon::OutlinedChatBubbleLeftEllipsis,
            self::Sms => Heroicon::OutlinedDevicePhoneMobile,
        };
    }
}
