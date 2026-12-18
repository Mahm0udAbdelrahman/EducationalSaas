<?php

namespace App\Filament\Dashboard\Resources\Exams\Pages;

use App\Filament\Dashboard\Resources\Exams\ExamResource;
use App\Models\Exam;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * The multiple-choice questions of an online exam. Saving recalculates the full mark from the questions' marks.
 * Questions lock once a student has started the exam, so everyone answers the same paper.
 *
 * @property Exam $record
 */
class EditQuestions extends EditRecord
{
    protected static string $resource = ExamResource::class;

    public function getTitle(): string
    {
        return __('Questions — :exam', ['exam' => $this->record->title]);
    }

    public function form(Schema $schema): Schema
    {
        $isLocked = $this->record->attempts()->exists();

        return $schema
            ->components([
                Repeater::make('questions')
                    ->label(__('Questions'))
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->disabled($isLocked)
                    ->helperText($isLocked ? __('Students have started this exam, so its questions can no longer change.') : null)
                    ->itemLabel(fn (array $state): ?string => str($state['body'] ?? '')->limit(60)->toString() ?: null)
                    ->collapsible()
                    ->cloneable()
                    ->addActionLabel(__('Add question'))
                    ->columnSpanFull()
                    ->schema([
                        Textarea::make('body')
                            ->label(__('Question'))
                            ->rows(2)
                            ->required(),
                        Repeater::make('options')
                            ->label(__('Choices'))
                            ->simple(TextInput::make('text')->required()->maxLength(500))
                            ->minItems(2)
                            ->maxItems(6)
                            ->defaultItems(4)
                            ->reorderable(false)
                            ->live(),
                        Select::make('correct_option')
                            ->label(__('Correct answer'))
                            ->options(fn (Get $get): array => collect($get('options') ?? [])
                                ->values()
                                ->map(fn (mixed $choice): string => (string) (is_array($choice) ? ($choice['text'] ?? '') : $choice))
                                ->mapWithKeys(fn (string $text, int $index): array => [$index => ($index + 1).'. '.str($text)->limit(40)])
                                ->all())
                            ->required(),
                        TextInput::make('marks')
                            ->label(__('Marks'))
                            ->numeric()
                            ->minValue(0.25)
                            ->default(1)
                            ->required(),
                    ])
                    ->columns(1),
            ]);
    }

    protected function afterSave(): void
    {
        $total = (float) $this->record->questions()->sum('marks');

        if ($total > 0) {
            $this->record->update(['max_score' => $total]);
        }
    }

    protected function getRedirectUrl(): ?string
    {
        return null;
    }
}
