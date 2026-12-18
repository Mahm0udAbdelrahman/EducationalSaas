<?php

namespace App\Filament\Dashboard\Resources\ClassSessions;

use App\Enums\NavigationGroup;
use App\Enums\UserRole;
use App\Filament\Dashboard\Resources\ClassSessions\Pages\ListClassSessions;
use App\Filament\Dashboard\Resources\ClassSessions\Pages\TakeAttendance;
use App\Filament\Dashboard\Resources\ClassSessions\Schemas\ClassSessionForm;
use App\Filament\Dashboard\Resources\ClassSessions\Tables\ClassSessionsTable;
use App\Models\ClassSession;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ClassSessionResource extends Resource
{
    protected static ?string $model = ClassSession::class;

    protected static ?string $slug = 'sessions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Attendance;

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return __('Session');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Sessions');
    }

    /**
     * Teachers only see the sessions of their own groups.
     *
     * @return Builder<ClassSession>
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->when(
                $user instanceof User && $user->role === UserRole::Teacher,
                fn (Builder $query) => $query->whereRelation('studyGroup', 'teacher_id', $user->id),
            );
    }

    public static function form(Schema $schema): Schema
    {
        return ClassSessionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ClassSessionsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListClassSessions::route('/'),
            'attendance' => TakeAttendance::route('/{record}/attendance'),
        ];
    }
}
