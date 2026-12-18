<?php

namespace App\Filament\Dashboard\Resources\Payments;

use App\Actions\Finance\VoidPayment;
use App\Enums\NavigationGroup;
use App\Enums\PaymentMethod;
use App\Filament\Dashboard\Resources\Payments\Pages\ManagePayments;
use App\Models\Payment;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use UnitEnum;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $slug = 'receipts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Finance;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'receipt_number';

    public static function getModelLabel(): string
    {
        return __('Receipt');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Receipts');
    }

    public static function table(Table $table): Table
    {
        return self::baseTable($table)
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student.profile', 'receivedBy']))
            ->columns([
                TextColumn::make('receipt_number')
                    ->label(__('Receipt'))
                    ->prefix('#')
                    ->searchable(),
                TextColumn::make('paid_at')
                    ->label(__('Date'))
                    ->dateTime('j M Y g:i A')
                    ->sortable(),
                TextColumn::make('student.name')
                    ->label(__('Student'))
                    ->description(fn (Payment $record): ?string => $record->student->profile?->code)
                    ->searchable(),
                ...self::paymentColumns(),
                TextColumn::make('receivedBy.name')
                    ->label(__('Received by')),
            ])
            ->filters([
                Filter::make('paid_at')
                    ->schema([
                        DatePicker::make('from')->label(__('From')),
                        DatePicker::make('until')->label(__('To')),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('paid_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, string $date) => $query->whereDate('paid_at', '<=', $date))),
                SelectFilter::make('method')
                    ->label(__('Payment method'))
                    ->options(PaymentMethod::class),
                SelectFilter::make('received_by')
                    ->label(__('Received by'))
                    ->options(fn (): array => User::query()->staff()->pluck('name', 'id')->all()),
                TernaryFilter::make('voided_at')
                    ->label(__('Voided'))
                    ->nullable(),
            ]);
    }

    /**
     * Ordering and actions shared with the receipts list on a student's page.
     */
    public static function baseTable(Table $table): Table
    {
        return $table
            ->defaultSort('receipt_number', 'desc')
            ->recordActions([
                Action::make('print')
                    ->label(__('Print'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->url(fn (Payment $record): string => route('tenant.receipts.print', $record), shouldOpenInNewTab: true),
                Action::make('void')
                    ->label(__('Void'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->modalDescription(__('The money this receipt settled becomes due again. The receipt stays on record, marked as voided.'))
                    ->schema([
                        TextInput::make('reason')
                            ->label(__('Reason'))
                            ->required()
                            ->maxLength(255),
                    ])
                    ->authorize(fn (Payment $record): bool => auth()->user()->can('void', $record))
                    ->action(fn (array $data, Payment $record, VoidPayment $voidPayment) => $voidPayment->handle($record, auth()->user(), $data['reason'])),
            ]);
    }

    /**
     * @return list<TextColumn>
     */
    public static function paymentColumns(): array
    {
        return [
            TextColumn::make('amount')
                ->label(__('Amount'))
                ->money('EGP')
                ->summarize(Sum::make()
                    ->label(__('Total collected'))
                    ->money('EGP')
                    ->query(fn (QueryBuilder $query) => $query->whereNull('voided_at'))),
            TextColumn::make('method')
                ->label(__('Payment method'))
                ->badge()
                ->color('gray'),
            TextColumn::make('voided_at')
                ->label(__('Status'))
                ->state(fn (Payment $record): string => $record->isVoided() ? __('Voided') : __('Valid'))
                ->badge()
                ->color(fn (Payment $record): string => $record->isVoided() ? 'danger' : 'success')
                ->tooltip(fn (Payment $record): ?string => $record->void_reason),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePayments::route('/'),
        ];
    }
}
