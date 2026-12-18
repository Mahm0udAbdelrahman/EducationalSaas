<?php

namespace App\Filament\Dashboard\Resources\Staff;

use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Resources\Staff\Pages\CreateStaff;
use App\Filament\Dashboard\Resources\Staff\Pages\EditStaff;
use App\Filament\Dashboard\Resources\Staff\Pages\ListStaff;
use App\Filament\Dashboard\Resources\Staff\Schemas\StaffForm;
use App\Filament\Dashboard\Resources\Staff\Tables\StaffTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Owners, teachers and assistants of the current tenant. Access is governed by UserPolicy.
 */
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Administration;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Staff member');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Staff');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->staff();
    }

    public static function form(Schema $schema): Schema
    {
        return StaffForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StaffTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
