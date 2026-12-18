<?php

namespace App\Filament\Dashboard\Resources\Students\Schemas;

use App\Rules\EgyptianPhone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Illuminate\Database\Eloquent\Builder;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Student'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label(__('Mobile number'))
                            ->tel()
                            ->required()
                            ->rule(new EgyptianPhone)
                            ->unique(ignoreRecord: true),
                        TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                    ]),
                Section::make(__('School details'))
                    ->relationship('profile')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('Student code'))
                            ->visibleOn(Operation::Edit),
                        Select::make('stage_id')
                            ->label(__('Stage'))
                            ->relationship('stage', 'name', modifyQueryUsing: fn (Builder $query) => $query->orderBy('sort_order'))
                            ->preload()
                            ->required(),
                        TextInput::make('school')
                            ->label(__('School'))
                            ->maxLength(255),
                        Textarea::make('notes')
                            ->label(__('Notes'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
