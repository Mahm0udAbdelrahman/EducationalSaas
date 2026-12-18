<?php

namespace App\Filament\Dashboard\Resources\ClassSessions\Tables;

use App\Enums\AttendanceStatus;
use App\Enums\SessionStatus;
use App\Filament\Dashboard\Resources\ClassSessions\ClassSessionResource;
use App\Models\ClassSession;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ClassSessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => self::withAttendanceSummary($query))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('date')->orderBy('starts_at'))
            ->columns(self::columns())
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('date')
                            ->label(__('Date'))
                            ->default(today()),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['date'] ?? null,
                        fn (Builder $query, string $date) => $query->onDate(Carbon::parse($date)),
                    ))
                    ->indicateUsing(fn (array $data): ?string => filled($data['date'] ?? null)
                        ? __('Date: :date', ['date' => Carbon::parse($data['date'])->translatedFormat('l j F')])
                        : null),
                SelectFilter::make('studyGroup')
                    ->label(__('Group'))
                    ->relationship('studyGroup', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(SessionStatus::class),
            ])
            ->recordUrl(fn (ClassSession $record): string => ClassSessionResource::getUrl('attendance', ['record' => $record]))
            ->recordActions([
                Action::make('cancel')
                    ->label(__('Cancel session'))
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('gray')
                    ->requiresConfirmation()
                    ->modalDescription(__('Students will not be expected in this session and nobody will be marked absent.'))
                    ->visible(fn (ClassSession $record): bool => $record->isOpen())
                    ->authorize(fn (ClassSession $record): bool => auth()->user()->can('update', $record))
                    ->action(fn (ClassSession $record) => $record->update(['status' => SessionStatus::Cancelled])),
                DeleteAction::make(),
            ]);
    }

    /**
     * The columns shared by the sessions list and the check-in page.
     *
     * @return list<TextColumn>
     */
    public static function columns(): array
    {
        return [
            TextColumn::make('date')
                ->label(__('Date'))
                ->date('D j M')
                ->sortable(),
            TextColumn::make('studyGroup.name')
                ->label(__('Group'))
                ->searchable(),
            TextColumn::make('studyGroup.teacher.name')
                ->label(__('Teacher')),
            TextColumn::make('time')
                ->label(__('Time'))
                ->state(fn (ClassSession $record): string => $record->startsAt()->format('g:i A').' – '.$record->endsAt()->format('g:i A')),
            TextColumn::make('room.name')
                ->label(__('Room'))
                ->placeholder('—'),
            TextColumn::make('attended_count')
                ->label(__('Attendance'))
                ->state(fn (ClassSession $record): string => "{$record->attended_count} / {$record->studyGroup->students_count}"),
            TextColumn::make('status')
                ->label(__('Status'))
                ->badge(),
        ];
    }

    /**
     * @param  Builder<ClassSession>  $query
     * @return Builder<ClassSession>
     */
    public static function withAttendanceSummary(Builder $query): Builder
    {
        return $query
            ->with(['studyGroup' => fn (BelongsTo $query) => $query->withCount('students')->with('teacher:id,name'), 'room:id,name'])
            ->withCount(['attendances as attended_count' => fn (Builder $query) => $query->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late])]);
    }
}
