<?php

namespace App\Filament\Dashboard\Resources\Students\RelationManagers;

use App\Actions\Wallet\DepositToWallet;
use App\Enums\Permission;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The student's online wallet: what came in (codes, deposits) and what was spent on courses.
 *
 * @property-read Student $ownerRecord
 */
class WalletTransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'walletTransactions';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Wallet');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('view', $ownerRecord) ?? false;
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Transaction'))
            ->description(fn (): string => __('Balance: :amount EGP', ['amount' => (string) $this->ownerRecord->walletBalance()]))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime('j M Y g:i A'),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge(),
                TextColumn::make('description')
                    ->label(__('Description')),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money('EGP')
                    ->color(fn (string $state): string => (float) $state < 0 ? 'danger' : 'success'),
            ])
            ->headerActions([
                Action::make('deposit')
                    ->label(__('Add to wallet'))
                    ->icon(Heroicon::OutlinedPlusCircle)
                    ->visible(fn (): bool => (bool) auth()->user()?->hasPermission(Permission::CollectPayments))
                    ->schema([
                        TextInput::make('amount')
                            ->label(__('Amount'))
                            ->numeric()
                            ->minValue(1)
                            ->suffix(__('EGP'))
                            ->required(),
                        TextInput::make('note')
                            ->label(__('Note'))
                            ->maxLength(255),
                    ])
                    ->action(fn (array $data, DepositToWallet $deposit) => $deposit->handle($this->ownerRecord, (string) $data['amount'], auth()->user(), $data['note'] ?? null)),
            ]);
    }
}
