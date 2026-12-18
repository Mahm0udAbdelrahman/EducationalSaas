<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Cash = 'cash';
    case VodafoneCash = 'vodafone_cash';
    case InstaPay = 'instapay';
    case BankTransfer = 'bank_transfer';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => __('Cash'),
            self::VodafoneCash => __('Vodafone Cash'),
            self::InstaPay => __('InstaPay'),
            self::BankTransfer => __('Bank transfer'),
        };
    }
}
