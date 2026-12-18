<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum WalletTransactionType: string implements HasColor, HasLabel
{
    case Recharge = 'recharge';
    case Deposit = 'deposit';
    case Purchase = 'purchase';
    case Refund = 'refund';

    public function getLabel(): string
    {
        return match ($this) {
            self::Recharge => __('Recharge code'),
            self::Deposit => __('Deposit at the center'),
            self::Purchase => __('Course purchase'),
            self::Refund => __('Refund'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Recharge, self::Deposit, self::Refund => 'success',
            self::Purchase => 'warning',
        };
    }
}
