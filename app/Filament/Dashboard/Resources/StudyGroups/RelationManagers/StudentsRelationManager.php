<?php

namespace App\Filament\Dashboard\Resources\StudyGroups\RelationManagers;

use App\Actions\Groups\EnrollStudent;
use App\Actions\Groups\TransferStudent;
use App\Enums\Permission;
use App\Exceptions\GroupIsFull;
use App\Models\Student;
use App\Models\StudyGroup;
use Filament\Actions\Action;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Enrollment is part of managing the group, so it is authorized by the group's policy,
 * not by the student's: Filament's built-in attach and detach actions check no policy on their own.
 *
 * @property-read StudyGroup $ownerRecord
 */
class StudentsRelationManager extends RelationManager
{
    protected static string $relationship = 'students';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Enrolled students');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('update', $ownerRecord) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modelLabel(__('Student'))
            ->pluralModelLabel(__('Students'))
            ->defaultSort('enrollments.enrolled_at', 'desc')
            ->columns([
                TextColumn::make('profile.code')
                    ->label(__('Code')),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('Mobile number'))
                    ->searchable(),
                TextColumn::make('enrolled_at')
                    ->label(__('Enrolled at'))
                    ->date(),
                TextColumn::make('discount_percentage')
                    ->label(__('Discount'))
                    ->suffix('%')
                    ->placeholder('—')
                    ->formatStateUsing(fn (int $state): ?int => $state ?: null),
            ])
            ->headerActions([
                $this->enrollAction(),
            ])
            ->recordActions([
                $this->discountAction(),
                $this->transferAction(),
                DetachAction::make()
                    ->label(__('Remove from group'))
                    ->authorize(fn (): bool => $this->canManageEnrollment()),
            ]);
    }

    private function enrollAction(): Action
    {
        return Action::make('enroll')
            ->label(__('Enroll a student'))
            ->icon(Heroicon::OutlinedUserPlus)
            ->authorize(fn (): bool => $this->canManageEnrollment())
            ->schema([
                Select::make('student_id')
                    ->label(__('Student'))
                    ->helperText(__('Search by name, mobile number or student code.'))
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => $this->notEnrolledStudents()
                        ->where(fn (Builder $query) => $query
                            ->whereLike('name', "%{$search}%")
                            ->orWhereLike('phone', "%{$search}%")
                            ->orWhereRelation('profile', 'code', $search))
                        ->limit(50)
                        ->pluck('name', 'id')
                        ->all())
                    ->getOptionLabelUsing(fn (int|string $value): ?string => Student::query()->find($value)?->name)
                    ->in(fn (): array => $this->notEnrolledStudents()->pluck('id')->all())
                    ->required(),
                DatePicker::make('enrolled_at')
                    ->label(__('Enrolled at'))
                    ->default(now())
                    ->required(),
            ])
            ->action(function (array $data, Action $action, EnrollStudent $enrollStudent): void {
                try {
                    $enrollStudent->handle(
                        $this->ownerRecord,
                        Student::query()->findOrFail($data['student_id']),
                        Carbon::parse($data['enrolled_at']),
                    );
                } catch (GroupIsFull $exception) {
                    $this->notifyFailure($exception, $action);
                }

                $action->success();
            })
            ->successNotificationTitle(__('Student enrolled.'));
    }

    /**
     * The discount applies to fees billed from now on; charges already made keep their amount.
     */
    private function discountAction(): Action
    {
        return Action::make('discount')
            ->label(__('Discount'))
            ->icon(Heroicon::OutlinedReceiptPercent)
            ->color('gray')
            ->authorize(fn (): bool => auth()->user()->hasPermission(Permission::ManageFinances))
            ->fillForm(fn (Student $record): array => ['discount_percentage' => $record->pivot->discount_percentage])
            ->schema([
                TextInput::make('discount_percentage')
                    ->label(__('Discount'))
                    ->helperText(__('Applies to fees billed from now on. 100% exempts the student completely.'))
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%')
                    ->required(),
            ])
            ->action(fn (array $data, Student $record) => $this->ownerRecord->students()->updateExistingPivot(
                $record->getKey(),
                ['discount_percentage' => (int) $data['discount_percentage']],
            ));
    }

    private function transferAction(): Action
    {
        return Action::make('transfer')
            ->label(__('Transfer'))
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->authorize(fn (): bool => $this->canManageEnrollment())
            ->modalHeading(fn (Student $record): string => __('Transfer :student to another group', ['student' => $record->name]))
            ->schema([
                Select::make('study_group_id')
                    ->label(__('New group'))
                    ->options(fn (Student $record): array => $this->transferTargets($record)
                        ->mapWithKeys(fn (StudyGroup $group): array => [$group->id => $this->groupOptionLabel($group)])
                        ->all())
                    ->disableOptionWhen(fn (string $value, Student $record): bool => (bool) $this->transferTargets($record)->firstWhere('id', (int) $value)?->isFull())
                    ->in(fn (Student $record): array => $this->transferTargets($record)->reject->isFull()->pluck('id')->all())
                    ->searchable()
                    ->required(),
            ])
            ->action(function (array $data, Student $record, Action $action, TransferStudent $transferStudent): void {
                try {
                    $transferStudent->handle($record, $this->ownerRecord, StudyGroup::query()->findOrFail($data['study_group_id']));
                } catch (GroupIsFull $exception) {
                    $this->notifyFailure($exception, $action);
                }

                $action->success();
            })
            ->successNotificationTitle(__('Student transferred.'));
    }

    /**
     * @return Builder<Student>
     */
    private function notEnrolledStudents(): Builder
    {
        return Student::query()->whereDoesntHave('studyGroups', fn (Builder $query) => $query->whereKey($this->ownerRecord->getKey()));
    }

    /**
     * Active groups of the same subject come first, since a transfer is usually to another time or teacher.
     *
     * @return EloquentCollection<int, StudyGroup>
     */
    private function transferTargets(Student $student): EloquentCollection
    {
        return once(fn () => StudyGroup::query()
            ->active()
            ->whereKeyNot($this->ownerRecord->getKey())
            ->whereDoesntHave('students', fn (Builder $query) => $query->whereKey($student->getKey()))
            ->with('teacher:id,name')
            ->withCount('students')
            ->orderByRaw('subject_id = ? desc', [$this->ownerRecord->subject_id])
            ->orderBy('name')
            ->get());
    }

    private function groupOptionLabel(StudyGroup $group): string
    {
        $seats = $group->capacity === null ? $group->students_count : "{$group->students_count}/{$group->capacity}";

        return "{$group->name} — {$group->teacher->name} ({$seats})";
    }

    private function notifyFailure(GroupIsFull $exception, Action $action): never
    {
        Notification::make()
            ->title($exception->getMessage())
            ->danger()
            ->send();

        $action->halt();
    }

    private function canManageEnrollment(): bool
    {
        return auth()->user()?->can('update', $this->ownerRecord) ?? false;
    }
}
