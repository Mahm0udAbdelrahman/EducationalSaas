<?php

namespace App\Filament\Dashboard\Resources\ClassSessions\Pages;

use App\Actions\Attendance\CloseSession;
use App\Actions\Attendance\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Filament\Dashboard\Pages\CheckIn;
use App\Filament\Dashboard\Resources\ClassSessions\ClassSessionResource;
use App\Models\ClassSession;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The attendance sheet of one session: every enrolled student with their status for it.
 *
 * @property ClassSession $record
 */
class TakeAttendance extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ClassSessionResource::class;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->authorizeAccess();
    }

    public function hydrate(): void
    {
        $this->authorizeAccess();
    }

    public function getTitle(): string
    {
        return __('Attendance sheet');
    }

    public function getSubheading(): string
    {
        $session = $this->record;

        return implode(' — ', array_filter([
            $session->studyGroup->name,
            $session->date->translatedFormat('l j F Y'),
            $session->startsAt()->format('g:i A').' – '.$session->endsAt()->format('g:i A'),
            $session->room?->name,
            $session->status->getLabel(),
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkIn')
                ->label(__('Check in by code'))
                ->icon(Heroicon::OutlinedQrCode)
                ->color('gray')
                ->url(CheckIn::getUrl())
                ->visible(CheckIn::canAccess()),
            Action::make('close')
                ->label(__('Close session'))
                ->icon(Heroicon::OutlinedLockClosed)
                ->requiresConfirmation()
                ->modalDescription(__('Every student without attendance will be marked absent. You can still correct the sheet afterwards.'))
                ->visible(fn (): bool => $this->record->isOpen())
                ->action(function (Action $action, CloseSession $closeSession): void {
                    $absentCount = $closeSession->handle($this->record, auth()->user());

                    $action->successNotificationTitle(__('Session closed. :count students marked absent.', ['count' => $absentCount]));
                    $action->success();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Student::query()
                ->whereHas('studyGroups', fn (Builder $query) => $query->whereKey($this->record->study_group_id))
                ->with(['profile', 'attendances' => fn (HasMany $query) => $query->where('class_session_id', $this->record->getKey())]))
            ->defaultSort('name')
            ->paginated(false)
            ->columns([
                TextColumn::make('profile.code')
                    ->label(__('Code'))
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('Mobile number')),
                TextColumn::make('attendance_status')
                    ->label(__('Status'))
                    ->state(fn (Student $record): ?AttendanceStatus => $record->attendances->first()?->status)
                    ->badge()
                    ->placeholder(__('Not recorded')),
                TextColumn::make('checked_in_at')
                    ->label(__('Arrived at'))
                    ->state(fn (Student $record): ?string => $record->attendances->first()?->checked_in_at?->format('g:i A'))
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('attendance_status')
                    ->label(__('Status'))
                    ->options([
                        'none' => __('Not recorded'),
                        ...collect(AttendanceStatus::cases())->mapWithKeys(fn (AttendanceStatus $status): array => [$status->value => $status->getLabel()]),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'none' => $query->whereDoesntHave('attendances', fn (Builder $query) => $query->where('class_session_id', $this->record->getKey())),
                        default => $query->whereHas('attendances', fn (Builder $query) => $query->where('class_session_id', $this->record->getKey())->where('status', $data['value'])),
                    }),
            ])
            ->recordActions(array_map($this->markAction(...), AttendanceStatus::cases()))
            ->toolbarActions([
                BulkActionGroup::make(array_map($this->markSelectedAction(...), AttendanceStatus::cases()))
                    ->label(__('Mark selected as')),
            ]);
    }

    private function markAction(AttendanceStatus $status): Action
    {
        return Action::make("mark_{$status->value}")
            ->label($status->getLabel())
            ->tooltip($status->getLabel())
            ->icon($status->getIcon())
            ->color($status->getColor())
            ->iconButton()
            ->action(fn (Student $record, RecordAttendance $recordAttendance) => $recordAttendance->handle($this->record, $record, $status, auth()->user()));
    }

    private function markSelectedAction(AttendanceStatus $status): BulkAction
    {
        return BulkAction::make("mark_selected_{$status->value}")
            ->label($status->getLabel())
            ->icon($status->getIcon())
            ->color($status->getColor())
            ->deselectRecordsAfterCompletion()
            ->action(fn (Collection $records, RecordAttendance $recordAttendance) => $records->each(
                fn (Student $student) => $recordAttendance->handle($this->record, $student, $status, auth()->user()),
            ));
    }

    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->can('update', $this->record), 403);
    }
}
