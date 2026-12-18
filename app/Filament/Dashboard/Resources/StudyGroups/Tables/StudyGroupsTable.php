<?php

namespace App\Filament\Dashboard\Resources\StudyGroups\Tables;

use App\Enums\BillingCycle;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class StudyGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                TextColumn::make('teacher.name')
                    ->label(__('Teacher'))
                    ->searchable(),
                TextColumn::make('subject.name')
                    ->label(__('Subject')),
                TextColumn::make('stage.name')
                    ->label(__('Stage')),
                TextColumn::make('students_count')
                    ->label(__('Students'))
                    ->counts('students')
                    ->formatStateUsing(fn (int $state, $record): string => $record->capacity ? "{$state} / {$record->capacity}" : (string) $state),
                TextColumn::make('price')
                    ->label(__('Price'))
                    ->money('EGP')
                    ->description(fn ($record): string => $record->billing_cycle->getLabel()),
                IconColumn::make('is_active')
                    ->label(__('Active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('teacher')
                    ->label(__('Teacher'))
                    ->relationship('teacher', 'name'),
                SelectFilter::make('subject')
                    ->label(__('Subject'))
                    ->relationship('subject', 'name'),
                SelectFilter::make('stage')
                    ->label(__('Stage'))
                    ->relationship('stage', 'name'),
                SelectFilter::make('billing_cycle')
                    ->label(__('Billing'))
                    ->options(BillingCycle::class),
                TernaryFilter::make('is_active')
                    ->label(__('Active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
