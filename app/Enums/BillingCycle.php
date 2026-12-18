<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BillingCycle: string implements HasLabel
{
    case Monthly = 'monthly';
    case PerSession = 'per_session';

    public function getLabel(): string
    {
        return match ($this) {
            self::Monthly => __('Monthly'),
            self::PerSession => __('Per session'),
        };
    }
}
