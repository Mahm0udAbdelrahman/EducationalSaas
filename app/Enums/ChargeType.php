<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ChargeType: string implements HasLabel
{
    case Monthly = 'monthly';
    case Session = 'session';

    public function getLabel(): string
    {
        return match ($this) {
            self::Monthly => __('Monthly fee'),
            self::Session => __('Session fee'),
        };
    }
}
