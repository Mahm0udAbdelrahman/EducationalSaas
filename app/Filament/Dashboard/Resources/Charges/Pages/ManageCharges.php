<?php

namespace App\Filament\Dashboard\Resources\Charges\Pages;

use App\Actions\Finance\GenerateMonthlyCharges;
use App\Filament\Dashboard\Resources\Charges\ChargeResource;
use App\Models\Charge;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class ManageCharges extends ManageRecords
{
    protected static string $resource = ChargeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateMonthlyCharges')
                ->label(__('Generate monthly fees'))
                ->icon(Heroicon::OutlinedCalendarDays)
                ->authorize(fn (): bool => auth()->user()->can('create', Charge::class))
                ->modalDescription(__('Bills every student of every active monthly group. Students already billed for that month are skipped, so it is safe to run again after new enrollments.'))
                ->schema([
                    Select::make('month')
                        ->label(__('Month'))
                        ->options(fn (): array => collect([today()->subMonthNoOverflow(), today(), today()->addMonthNoOverflow()])
                            ->mapWithKeys(fn (Carbon $month): array => [$month->format('Y-m') => $month->translatedFormat('F Y')])
                            ->all())
                        ->default(today()->format('Y-m'))
                        ->required(),
                ])
                ->action(function (array $data, Action $action, GenerateMonthlyCharges $generateMonthlyCharges): void {
                    $created = $generateMonthlyCharges->handle(Carbon::createFromFormat('Y-m', $data['month'])->startOfMonth());

                    $action->successNotificationTitle(__(':count new charges.', ['count' => $created]));
                    $action->success();
                }),
        ];
    }
}
