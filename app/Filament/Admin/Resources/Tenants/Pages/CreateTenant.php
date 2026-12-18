<?php

namespace App\Filament\Admin\Resources\Tenants\Pages;

use App\Actions\Tenants\CreateTenant as CreateTenantAction;
use App\Data\NewTenant;
use App\Filament\Admin\Resources\Tenants\TenantResource;
use App\Models\Tenant;
use Filament\Resources\Pages\CreateRecord;
use SensitiveParameter;

class CreateTenant extends CreateRecord
{
    protected static string $resource = TenantResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(#[SensitiveParameter] array $data): Tenant
    {
        return app(CreateTenantAction::class)->handle(NewTenant::fromValidated($data));
    }
}
