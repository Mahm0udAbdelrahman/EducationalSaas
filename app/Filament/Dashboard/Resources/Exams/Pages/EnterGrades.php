<?php

namespace App\Filament\Dashboard\Resources\Exams\Pages;

use App\Actions\Exams\PublishExamResults;
use App\Actions\Exams\RecordExamScore;
use App\Exceptions\InvalidExamScore;
use App\Filament\Dashboard\Resources\Exams\ExamResource;
use App\Models\Exam;
use App\Models\ExamResult;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * The grade sheet of one exam: every student in the group with a box for their score and their place.
 *
 * @property Exam $record
 */
class EnterGrades extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = ExamResource::class;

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
        return $this->record->title;
    }

    public function getSubheading(): string
    {
        $average = $this->record->averageScore();

        return implode(' — ', array_filter([
            $this->record->audienceName(),
            $this->record->held_on->translatedFormat('l j F Y'),
            __('Full mark: :max', ['max' => (float) $this->record->max_score]),
            $average === null ? null : __('Average: :average', ['average' => $average]),
            $this->record->isPublished() ? __('Sent to parents') : null,
        ]));
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('publish')
                ->label(__('Send results to parents'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->requiresConfirmation()
                ->modalDescription(__('Each parent gets the student\'s score and place on WhatsApp. Grades can still be corrected afterwards, but they will not be sent again.'))
                ->authorize(fn (): bool => auth()->user()->can('publish', $this->record))
                ->action(function (Action $action, PublishExamResults $publishExamResults): void {
                    $count = $publishExamResults->handle($this->record);

                    $action->successNotificationTitle(__('Results published. :count messages queued.', ['count' => $count]));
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
            ->query(fn (): Builder => $this->record->candidates()
                ->with(['profile', 'examResults' => fn (HasMany $query) => $query->where('exam_id', $this->record->getKey())]))
            ->defaultSort('name')
            ->paginated(false)
            ->columns([
                TextColumn::make('profile.code')
                    ->label(__('Code'))
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('Name'))
                    ->searchable(),
                TextInputColumn::make('score')
                    ->label(__('Score'))
                    ->type('number')
                    ->step('0.25')
                    ->rules(['nullable', 'numeric', 'min:0', 'max:'.(float) $this->record->max_score])
                    ->suffix('/ '.(float) $this->record->max_score)
                    ->state(fn (Student $record): ?string => $this->resultOf($record)?->score)
                    ->updateStateUsing(fn (?string $state, Student $record) => $this->saveScore($record, $state))
                    ->partiallyRenderColumnsAfterStateUpdated(['rank', 'status']),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->state(fn (Student $record): ?string => match (true) {
                        $this->resultOf($record) === null => null,
                        $this->resultOf($record)->was_absent => __('Absent'),
                        default => __('Graded'),
                    })
                    ->badge()
                    ->color(fn (?string $state): string => $state === __('Absent') ? 'danger' : 'success')
                    ->placeholder(__('Not recorded')),
                TextColumn::make('rank')
                    ->label(__('Place'))
                    ->state(fn (Student $record): ?int => $this->ranks()[$record->getKey()] ?? null)
                    ->placeholder('—'),
            ])
            ->recordActions([
                Action::make('absent')
                    ->label(__('Absent'))
                    ->tooltip(__('Mark absent from the exam'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->iconButton()
                    ->action(fn (Student $record) => $this->saveScore($record, null, markAbsent: true)),
            ]);
    }

    /**
     * A blank box clears the student's entry; marking them absent records that they missed the exam.
     */
    private function saveScore(Student $student, ?string $score, bool $markAbsent = false): void
    {
        if ($score === null && ! $markAbsent) {
            ExamResult::query()->where('exam_id', $this->record->getKey())->where('student_id', $student->getKey())->delete();

            return;
        }

        try {
            app(RecordExamScore::class)->handle($this->record, $student, $score, auth()->user());
        } catch (InvalidExamScore $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
        }

        $student->load(['examResults' => fn (HasMany $query) => $query->where('exam_id', $this->record->getKey())]);
    }

    private function resultOf(Student $student): ?ExamResult
    {
        return $student->examResults->first();
    }

    /**
     * @return Collection<int, int>
     */
    private function ranks(): Collection
    {
        return once(fn (): Collection => $this->record->ranks());
    }

    protected function authorizeAccess(): void
    {
        abort_unless(auth()->user()?->can('update', $this->record), 403);
    }
}
