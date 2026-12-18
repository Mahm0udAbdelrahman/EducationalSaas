<?php

namespace App\Filament\Dashboard\Resources\Payments\Pages;

use App\Filament\Dashboard\Actions\CollectPaymentAction;
use App\Filament\Dashboard\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ManageRecords;

class ManagePayments extends ManageRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CollectPaymentAction::make(),
        ];
    }
}
