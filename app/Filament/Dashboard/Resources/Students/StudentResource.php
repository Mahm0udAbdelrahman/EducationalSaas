<?php

namespace App\Filament\Dashboard\Resources\Students;

use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Resources\Students\Pages\CreateStudent;
use App\Filament\Dashboard\Resources\Students\Pages\EditStudent;
use App\Filament\Dashboard\Resources\Students\Pages\ListStudents;
use App\Filament\Dashboard\Resources\Students\RelationManagers\AttendancesRelationManager;
use App\Filament\Dashboard\Resources\Students\RelationManagers\ChargesRelationManager;
use App\Filament\Dashboard\Resources\Students\RelationManagers\ExamResultsRelationManager;
use App\Filament\Dashboard\Resources\Students\RelationManagers\GuardiansRelationManager;
use App\Filament\Dashboard\Resources\Students\RelationManagers\PaymentsRelationManager;
use App\Filament\Dashboard\Resources\Students\RelationManagers\WalletTransactionsRelationManager;
use App\Filament\Dashboard\Resources\Students\Schemas\StudentForm;
use App\Filament\Dashboard\Resources\Students\Tables\StudentsTable;
use App\Models\Student;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class StudentResource extends Resource
{
    protected static ?string $model = Student::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Students;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return __('Student');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Students');
    }

    /**
     * @return list<string>
     */
    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'phone', 'profile.code'];
    }

    public static function form(Schema $schema): Schema
    {
        return StudentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StudentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            GuardiansRelationManager::class,
            AttendancesRelationManager::class,
            ExamResultsRelationManager::class,
            ChargesRelationManager::class,
            PaymentsRelationManager::class,
            WalletTransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudents::route('/'),
            'create' => CreateStudent::route('/create'),
            'edit' => EditStudent::route('/{record}/edit'),
        ];
    }
}
