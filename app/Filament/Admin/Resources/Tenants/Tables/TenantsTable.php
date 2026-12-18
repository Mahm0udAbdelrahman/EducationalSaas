<?php

namespace App\Filament\Admin\Resources\Tenants\Tables;

use App\Enums\SubscriptionState;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Filament\Admin\Actions\RecordSubscriptionPaymentAction;
use App\Models\Tenant;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * No delete action on purpose: deleting a tenant drops its database. Suspend it instead.
 */
class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['plan', 'domains']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                TextColumn::make('id')
                    ->label(__('Identifier'))
                    ->searchable()
                    ->copyable(),
                TextColumn::make('type')
                    ->label(__('Type'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge(),
                TextColumn::make('plan.name')
                    ->label(__('Plan'))
                    ->placeholder('—'),
                TextColumn::make('subscription')
                    ->label(__('Subscription'))
                    ->state(fn (Tenant $record): SubscriptionState => $record->subscriptionState())
                    ->badge()
                    ->description(fn (Tenant $record): ?string => $record->accessEndsAt() === null
                        ? null
                        : __('Until :date', ['date' => $record->accessEndsAt()->translatedFormat('j M Y')])),
                TextColumn::make('domains.domain')
                    ->label(__('Domains'))
                    ->listWithLineBreaks(),
                TextColumn::make('created_at')
                    ->label(__('Created at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('Type'))
                    ->options(TenantType::class),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(TenantStatus::class),
            ])
            ->recordActions([
                RecordSubscriptionPaymentAction::make(),
                EditAction::make(),
            ]);
    }
}
