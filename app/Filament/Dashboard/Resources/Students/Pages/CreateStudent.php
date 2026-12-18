<?php

namespace App\Filament\Dashboard\Resources\Students\Pages;

use App\Actions\Subscriptions\EnsureWithinPlanLimits;
use App\Filament\Dashboard\Resources\Students\StudentResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    /**
     * Stop before saving when the plan is full, instead of failing inside the save.
     */
    protected function beforeCreate(): void
    {
        $limitMessage = app(EnsureWithinPlanLimits::class)->studentLimitMessage();

        if ($limitMessage !== null) {
            Notification::make()->danger()->title($limitMessage)->persistent()->send();

            $this->halt();
        }
    }
}
