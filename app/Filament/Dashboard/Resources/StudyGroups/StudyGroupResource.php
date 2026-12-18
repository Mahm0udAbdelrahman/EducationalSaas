<?php

namespace App\Filament\Dashboard\Resources\StudyGroups;

use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Resources\StudyGroups\Pages\CreateStudyGroup;
use App\Filament\Dashboard\Resources\StudyGroups\Pages\EditStudyGroup;
use App\Filament\Dashboard\Resources\StudyGroups\Pages\ListStudyGroups;
use App\Filament\Dashboard\Resources\StudyGroups\RelationManagers\StudentsRelationManager;
use App\Filament\Dashboard\Resources\StudyGroups\Schemas\StudyGroupForm;
use App\Filament\Dashboard\Resources\StudyGroups\Tables\StudyGroupsTable;
use App\Models\StudyGroup;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StudyGroupResource extends Resource
{
    protected static ?string $model = StudyGroup::class;

    protected static ?string $slug = 'groups';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Academics;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Group');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Groups');
    }

    public static function form(Schema $schema): Schema
    {
        return StudyGroupForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudyGroupsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            StudentsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudyGroups::route('/'),
            'create' => CreateStudyGroup::route('/create'),
            'edit' => EditStudyGroup::route('/{record}/edit'),
        ];
    }
}
