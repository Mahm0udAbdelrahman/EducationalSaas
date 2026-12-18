<?php

namespace App\Filament\Dashboard\Resources\Students\Tables;

use App\Models\Stage;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Js;
use Livewire\Component;

class StudentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['profile.stage', 'guardians']))
            ->columns([
                TextColumn::make('profile.code')
                    ->label(__('Code'))
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('Mobile number'))
                    ->searchable(),
                TextColumn::make('profile.stage.name')
                    ->label(__('Stage')),
                TextColumn::make('guardians.phone')
                    ->label(__('Guardian mobile'))
                    ->listWithLineBreaks()
                    ->searchable(),
                TextColumn::make('study_groups_count')
                    ->label(__('Groups'))
                    ->counts('studyGroups'),
                TextColumn::make('created_at')
                    ->label(__('Created at'))
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('stage')
                    ->label(__('Stage'))
                    ->options(fn (): array => Stage::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'],
                        fn (Builder $query, string $stageId) => $query->whereRelation('profile', 'stage_id', $stageId),
                    )),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkAction::make('printCards')
                    ->label(__('Print cards'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('gray')
                    ->deselectRecordsAfterCompletion()
                    ->action(fn (Collection $records, Component $livewire) => $livewire->js(sprintf(
                        'window.open(%s, "_blank")',
                        Js::from(route('tenant.student-cards', ['ids' => $records->modelKeys()])),
                    ))),
            ]);
    }
}
