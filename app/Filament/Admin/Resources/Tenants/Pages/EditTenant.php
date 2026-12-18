<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Filament\Admin\Actions\RecordSubscriptionPaymentAction;
use App\Filament\Admin\Resources\Tenants\TenantResource;
use Filament\Resources\Pages\EditRecord;

class EditTenant extends EditRecord
{
    protected static string $resource = TenantResource::class;

    protected function getHeaderActions(): array
    {
        return [
            RecordSubscriptionPaymentAction::make()->after(fn () => $this->refreshFormData(['status', 'plan_id', 'subscription_ends_at'])),
        ];
    }
}
