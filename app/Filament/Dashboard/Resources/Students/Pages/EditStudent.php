<?php

namespace App\Filament\Dashboard\Resources\Students\Pages;

use App\Filament\Dashboard\Actions\CollectPaymentAction;
use App\Filament\Dashboard\Actions\RemindGuardiansAction;
use App\Filament\Dashboard\Resources\Students\StudentResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CollectPaymentAction::make()->forStudent(fn () => $this->getRecord()),
            RemindGuardiansAction::make()->forStudent(fn () => $this->getRecord()),
            Action::make('printCard')
                ->label(__('Print card'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(fn (): string => route('tenant.student-cards', ['ids' => [$this->getRecord()->getKey()]]), shouldOpenInNewTab: true),
            Action::make('printReport')
                ->label(__('Student report'))
                ->icon(Heroicon::OutlinedDocumentChartBar)
                ->color('gray')
                ->url(fn (): string => route('tenant.students.report', ['student' => $this->getRecord()]), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }
}
