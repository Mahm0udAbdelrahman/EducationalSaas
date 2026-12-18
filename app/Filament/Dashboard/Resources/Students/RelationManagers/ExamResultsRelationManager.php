<?php

namespace App\Filament\Dashboard\Resources\Students\RelationManagers;

use App\Models\ExamResult;
use App\Models\Student;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only grades of a student across all their exams.
 *
 * @property-read Student $ownerRecord
 */
class ExamResultsRelationManager extends RelationManager
{
    protected static string $relationship = 'examResults';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Grades');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('view', $ownerRecord) ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Grade'))
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['exam.studyGroup:id,name', 'exam.course:id,title'])
                ->join('exams', 'exams.id', '=', 'exam_results.exam_id')
                ->select('exam_results.*'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('exams.held_on'))
            ->columns([
                TextColumn::make('exam.held_on')
                    ->label(__('Date'))
                    ->date('D j M Y'),
                TextColumn::make('exam.title')
                    ->label(__('Exam')),
                TextColumn::make('group')
                    ->label(__('Group'))
                    ->state(fn (ExamResult $record): string => $record->exam->audienceName()),
                TextColumn::make('score')
                    ->label(__('Score'))
                    ->formatStateUsing(fn (ExamResult $record): string => (float) $record->score.' / '.(float) $record->exam->max_score)
                    ->placeholder(__('Absent')),
                TextColumn::make('percentage')
                    ->label('%')
                    ->state(fn (ExamResult $record): ?float => $record->percentage())
                    ->placeholder('—'),
                TextColumn::make('rank')
                    ->label(__('Place'))
                    ->state(function (ExamResult $record): ?string {
                        $ranks = $record->exam->ranks();

                        return isset($ranks[$record->student_id])
                            ? __(':rank of :count', ['rank' => $ranks[$record->student_id], 'count' => $ranks->count()])
                            : null;
                    })
                    ->placeholder('—'),
            ]);
    }
}
