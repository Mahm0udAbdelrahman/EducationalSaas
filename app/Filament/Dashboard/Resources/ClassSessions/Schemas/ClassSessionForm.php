<?php

namespace App\Filament\Dashboard\Resources\ClassSessions\Schemas;

use App\Enums\UserRole;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

/**
 * An extra session outside the weekly schedule, such as a revision or a make-up class.
 */
class ClassSessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('study_group_id')
                    ->label(__('Group'))
                    ->relationship('studyGroup', 'name', modifyQueryUsing: fn (Builder $query) => $query
                        ->active()
                        ->when(auth()->user()?->role === UserRole::Teacher, fn (Builder $query) => $query->where('teacher_id', auth()->id())))
                    ->searchable()
                    ->preload()
                    ->required()
                    ->columnSpanFull(),
                DatePicker::make('date')
                    ->label(__('Date'))
                    ->default(today())
                    ->required(),
                Select::make('room_id')
                    ->label(__('Room'))
                    ->relationship('room', 'name')
                    ->preload(),
                TimePicker::make('starts_at')
                    ->label(__('From'))
                    ->seconds(false)
                    ->required(),
                TimePicker::make('ends_at')
                    ->label(__('To'))
                    ->seconds(false)
                    ->after('starts_at')
                    ->required(),
            ]);
    }
}
