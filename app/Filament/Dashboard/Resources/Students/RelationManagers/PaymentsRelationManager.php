<?php

namespace App\Filament\Dashboard\Resources\Students\RelationManagers;

use App\Filament\Dashboard\Resources\Payments\PaymentResource;
use App\Models\Payment;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Receipts');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('viewAny', Payment::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return PaymentResource::baseTable($table)
            ->modelLabel(__('Receipt'))
            ->columns([
                TextColumn::make('receipt_number')
                    ->label(__('Receipt'))
                    ->prefix('#'),
                TextColumn::make('paid_at')
                    ->label(__('Date'))
                    ->dateTime('j M Y g:i A'),
                ...PaymentResource::paymentColumns(),
            ]);
    }
}
