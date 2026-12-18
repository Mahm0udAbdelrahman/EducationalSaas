<?php

namespace App\Filament\Dashboard\Resources\Staff\Pages;

use App\Actions\Subscriptions\EnsureWithinPlanLimits;
use App\Filament\Dashboard\Resources\Staff\StaffResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    /**
     * Stop before saving when the plan is full, instead of failing inside the save.
     */
    protected function beforeCreate(): void
    {
        $limitMessage = app(EnsureWithinPlanLimits::class)->staffLimitMessage();

        if ($limitMessage !== null) {
            Notification::make()->danger()->title($limitMessage)->persistent()->send();

            $this->halt();
        }
    }
}
