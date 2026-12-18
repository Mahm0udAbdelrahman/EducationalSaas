<?php

namespace App\Filament\Dashboard\Resources\StudyGroups\Pages;

use App\Filament\Dashboard\Resources\StudyGroups\StudyGroupResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStudyGroup extends EditRecord
{
    protected static string $resource = StudyGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
