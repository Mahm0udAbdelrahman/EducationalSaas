<?php

namespace App\Filament\Dashboard\Resources\ClassSessions\Pages;

use App\Actions\Attendance\OpenSessionsForDate;
use App\Filament\Dashboard\Resources\ClassSessions\ClassSessionResource;
use App\Models\ClassSession;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class ListClassSessions extends ListRecords
{
    protected static string $resource = ClassSessionResource::class;

    /**
     * Today's sessions exist as soon as anyone opens the list.
     */
    public function mount(): void
    {
        app(OpenSessionsForDate::class)->handle(today());

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('openSessions')
                ->label(__('Prepare a day\'s sessions'))
                ->icon(Heroicon::OutlinedCalendarDays)
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()->can('create', ClassSession::class))
                ->modalDescription(__('Creates the sessions of every active group scheduled on that day, so you can take attendance ahead of time.'))
                ->schema([
                    DatePicker::make('date')
                        ->label(__('Date'))
                        ->default(today()->addDay())
                        ->minDate(today())
                        ->required(),
                ])
                ->action(function (array $data, Action $action, OpenSessionsForDate $openSessionsForDate): void {
                    $openSessionsForDate->handle(Carbon::parse($data['date']));

                    $action->success();
                })
                ->successNotificationTitle(__('Sessions are ready.')),
            CreateAction::make()
                ->label(__('Extra session'))
                ->createAnother(false),
        ];
    }
}
