<?php

namespace App\Filament\Admin\Resources\Tenants\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptionPayments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Subscription payments');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Payment'))
            ->defaultSort('paid_at', 'desc')
            ->columns([
                TextColumn::make('paid_at')
                    ->label(__('Date'))
                    ->dateTime('j M Y'),
                TextColumn::make('plan.name')
                    ->label(__('Plan'))
                    ->placeholder('—'),
                TextColumn::make('amount')
                    ->label(__('Amount'))
                    ->money('EGP'),
                TextColumn::make('method')
                    ->label(__('Payment method')),
                TextColumn::make('covers_from')
                    ->label(__('Period'))
                    ->formatStateUsing(fn ($record): string => $record->covers_from->translatedFormat('j M Y').' – '.$record->covers_until->translatedFormat('j M Y')),
                TextColumn::make('reference')
                    ->label(__('Transaction reference'))
                    ->placeholder('—'),
                TextColumn::make('recordedBy.name')
                    ->label(__('Recorded by'))
                    ->placeholder('—'),
            ]);
    }
}
