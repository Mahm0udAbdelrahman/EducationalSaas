<?php

namespace App\Filament\Admin\Resources\Plans;

use App\Filament\Admin\Resources\Plans\Pages\ManagePlans;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * No delete action: platforms and past payments point at their plan. Deactivate a plan instead.
 */
class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Plan');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Plans');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('Name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('monthly_price')
                    ->label(__('Monthly price'))
                    ->numeric()
                    ->minValue(0)
                    ->suffix(__('EGP'))
                    ->required(),
                TextInput::make('max_students')
                    ->label(__('Maximum students'))
                    ->helperText(__('Leave empty for unlimited.'))
                    ->integer()
                    ->minValue(1),
                TextInput::make('max_staff')
                    ->label(__('Maximum teachers and assistants'))
                    ->helperText(__('Leave empty for unlimited.'))
                    ->integer()
                    ->minValue(0),
                TextInput::make('sort_order')
                    ->label(__('Order'))
                    ->integer()
                    ->default(0),
                Toggle::make('is_active')
                    ->label(__('Offered to new platforms'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('tenants'))
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name')),
                TextColumn::make('monthly_price')
                    ->label(__('Monthly price'))
                    ->money('EGP'),
                TextColumn::make('max_students')
                    ->label(__('Maximum students'))
                    ->placeholder(__('Unlimited')),
                TextColumn::make('max_staff')
                    ->label(__('Maximum teachers and assistants'))
                    ->placeholder(__('Unlimited')),
                TextColumn::make('tenants_count')
                    ->label(__('Platforms')),
                IconColumn::make('is_active')
                    ->label(__('Offered'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePlans::route('/'),
        ];
    }
}
