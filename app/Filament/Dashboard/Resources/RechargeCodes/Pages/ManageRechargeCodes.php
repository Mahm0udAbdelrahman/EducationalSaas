<?php

namespace App\Filament\Dashboard\Resources\RechargeCodes\Pages;

use App\Actions\Wallet\GenerateRechargeCodes;
use App\Filament\Dashboard\Resources\RechargeCodes\RechargeCodeResource;
use App\Models\RechargeCode;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

class ManageRechargeCodes extends ManageRecords
{
    protected static string $resource = RechargeCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label(__('Generate codes'))
                ->icon(Heroicon::OutlinedPlus)
                ->authorize(fn (): bool => auth()->user()->can('create', RechargeCode::class))
                ->schema([
                    TextInput::make('count')
                        ->label(__('Number of codes'))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(GenerateRechargeCodes::MAX_PER_BATCH)
                        ->default(50)
                        ->required(),
                    TextInput::make('amount')
                        ->label(__('Value of each code'))
                        ->numeric()
                        ->minValue(1)
                        ->suffix(__('EGP'))
                        ->required(),
                    TextInput::make('batch')
                        ->label(__('Batch name'))
                        ->default(fn (): string => now()->format('Y-m-d H:i'))
                        ->required()
                        ->maxLength(255),
                    DatePicker::make('expires_at')
                        ->label(__('Expires'))
                        ->minDate(today()->addDay()),
                ])
                ->action(function (array $data, Action $action, GenerateRechargeCodes $generate): void {
                    $codes = $generate->handle(
                        (int) $data['count'],
                        (string) $data['amount'],
                        $data['batch'],
                        auth()->user(),
                        filled($data['expires_at'] ?? null) ? Carbon::parse($data['expires_at'])->endOfDay() : null,
                    );

                    $action->successNotificationTitle(__(':count codes generated.', ['count' => $codes->count()]));
                    $action->success();
                }),
        ];
    }
}
