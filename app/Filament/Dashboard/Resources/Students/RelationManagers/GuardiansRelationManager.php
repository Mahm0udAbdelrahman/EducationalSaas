<?php

namespace App\Filament\Dashboard\Resources\Students\RelationManagers;

use App\Enums\GuardianRelationship;
use App\Models\Student;
use App\Rules\EgyptianPhone;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Guardians are added from their child's page. Brothers and sisters share a guardian by attaching it.
 *
 * @property-read Student $ownerRecord
 */
class GuardiansRelationManager extends RelationManager
{
    protected static string $relationship = 'guardians';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Guardians');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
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
                self::relationshipSelect(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modelLabel(__('Guardian'))
            ->pluralModelLabel(__('Guardians'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name')),
                TextColumn::make('phone')
                    ->label(__('Mobile number')),
                TextColumn::make('relationship')
                    ->label(__('Relationship'))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => GuardianRelationship::from($state)->getLabel()),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('Add a guardian')),
                AttachAction::make()
                    ->label(__('Link an existing guardian'))
                    ->recordSelectSearchColumns(['name', 'phone'])
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        self::relationshipSelect(),
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make()
                    ->label(__('Unlink')),
            ]);
    }

    private static function relationshipSelect(): Select
    {
        return Select::make('relationship')
            ->label(__('Relationship'))
            ->options(GuardianRelationship::class)
            ->default(GuardianRelationship::Father)
            ->required();
    }
}
