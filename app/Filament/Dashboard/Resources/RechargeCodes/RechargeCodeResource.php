<?php

namespace App\Filament\Dashboard\Resources\RechargeCodes;

use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Resources\RechargeCodes\Pages\ManageRechargeCodes;
use App\Models\RechargeCode;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class RechargeCodeResource extends Resource
{
    protected static ?string $model = RechargeCode::class;

    protected static ?string $slug = 'recharge-codes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::OnlineLearning;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Recharge code');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Recharge codes');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('redeemedBy:id,name'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('Code'))
                    ->formatStateUsing(fn (RechargeCode $record): string => $record->formattedCode())
                    ->fontFamily('mono')
                    ->copyable()
                    ->searchable(),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money('EGP'),
                TextColumn::make('batch')
                    ->label(__('Batch'))
                    ->searchable(),
                TextColumn::make('redeemedBy.name')
                    ->label(__('Used by'))
                    ->description(fn (RechargeCode $record): ?string => $record->redeemed_at?->translatedFormat('j M Y g:i A'))
                    ->placeholder(__('Not used')),
                TextColumn::make('expires_at')
                    ->label(__('Expires'))
                    ->date('j M Y')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('batch')
                    ->label(__('Batch'))
                    ->options(fn (): array => RechargeCode::query()->distinct()->orderByDesc('batch')->pluck('batch', 'batch')->all()),
                TernaryFilter::make('redeemed')
                    ->label(__('Used'))
                    ->nullable()
                    ->attribute('redeemed_at'),
            ])
            ->headerActions([
                Action::make('printBatch')
                    ->label(__('Print unused codes'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn ($livewire): string => route('tenant.recharge-codes.print', ['batch' => $livewire->getTableFilterState('batch')['value'] ?? null]), shouldOpenInNewTab: true),
            ])
            ->recordActions([
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRechargeCodes::route('/'),
        ];
    }
}
