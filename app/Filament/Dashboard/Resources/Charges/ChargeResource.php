<?php

namespace App\Filament\Dashboard\Resources\Charges;

use App\Actions\Finance\WaiveCharge;
use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Actions\CollectPaymentAction;
use App\Filament\Dashboard\Resources\Charges\Pages\ManageCharges;
use App\Models\Charge;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ChargeResource extends Resource
{
    protected static ?string $model = Charge::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCurrencyDollar;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Finance;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Charge');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Charges');
    }

    public static function table(Table $table): Table
    {
        return self::baseTable($table)
            ->modifyQueryUsing(fn (Builder $query) => $query->with('student.profile'))
            ->columns([
                TextColumn::make('student.profile.code')
                    ->label(__('Code'))
                    ->searchable(),
                TextColumn::make('student.name')
                    ->label(__('Student'))
                    ->searchable(),
                ...self::chargeColumns(),
            ])
            ->recordActions([
                CollectPaymentAction::make()
                    ->forStudent(fn (Charge $record) => $record->student)
                    ->visible(fn (Charge $record): bool => $record->remaining()->isPositive()),
                self::waiveAction(),
            ]);
    }

    /**
     * Filters and ordering shared with the charges list on a student's page.
     */
    public static function baseTable(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderByRaw('coalesce(period, date(created_at)) desc')->orderByDesc('id'))
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(ChargeStatus::class)
                    ->query(fn (Builder $query, array $data): Builder => match (ChargeStatus::tryFrom($data['value'] ?? '')) {
                        ChargeStatus::Unpaid => $query->whereNull('waived_at')->where('paid_amount', 0),
                        ChargeStatus::PartiallyPaid => $query->whereNull('waived_at')->where('paid_amount', '>', 0)->whereColumn('paid_amount', '<', 'amount'),
                        ChargeStatus::Paid => $query->whereNull('waived_at')->whereColumn('paid_amount', '>=', 'amount'),
                        ChargeStatus::Waived => $query->whereNotNull('waived_at'),
                        null => $query,
                    }),
                SelectFilter::make('type')
                    ->label(__('Type'))
                    ->options(ChargeType::class),
                SelectFilter::make('studyGroup')
                    ->label(__('Group'))
                    ->relationship('studyGroup', 'name')
                    ->searchable()
                    ->preload(),
            ]);
    }

    /**
     * @return list<TextColumn>
     */
    public static function chargeColumns(): array
    {
        return [
            TextColumn::make('description')
                ->label(__('Description'))
                ->searchable(),
            TextColumn::make('amount')
                ->label(__('Amount'))
                ->money('EGP'),
            TextColumn::make('paid_amount')
                ->label(__('Paid'))
                ->money('EGP'),
            TextColumn::make('remaining')
                ->label(__('Remaining'))
                ->state(fn (Charge $record): string => (string) $record->remaining())
                ->money('EGP'),
            TextColumn::make('status')
                ->label(__('Status'))
                ->state(fn (Charge $record): ChargeStatus => $record->status())
                ->badge(),
        ];
    }

    public static function waiveAction(): Action
    {
        return Action::make('waive')
            ->label(__('Waive'))
            ->icon(Heroicon::OutlinedHandRaised)
            ->color('gray')
            ->requiresConfirmation()
            ->modalDescription(__('What is left of this charge will no longer be due. Money already paid on it stays paid.'))
            ->authorize(fn (Charge $record): bool => auth()->user()->can('waive', $record))
            ->action(fn (Charge $record, WaiveCharge $waiveCharge) => $waiveCharge->handle($record, auth()->user()));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCharges::route('/'),
        ];
    }
}
