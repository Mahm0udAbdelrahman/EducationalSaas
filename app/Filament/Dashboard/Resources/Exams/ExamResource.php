<?php

namespace App\Filament\Dashboard\Resources\Exams;

use App\Enums\NavigationGroup;
use App\Enums\UserRole;
use App\Filament\Dashboard\Resources\Exams\Pages\EditQuestions;
use App\Filament\Dashboard\Resources\Exams\Pages\EnterGrades;
use App\Filament\Dashboard\Resources\Exams\Pages\ManageExams;
use App\Models\Exam;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ExamResource extends Resource
{
    protected static ?string $model = Exam::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Exams;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Exam');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Exams');
    }

    /**
     * Teachers only see the exams of their own groups.
     *
     * @return Builder<Exam>
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()
            ->when(
                $user instanceof User && $user->role === UserRole::Teacher,
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->whereRelation('studyGroup', 'teacher_id', $user->id)
                    ->orWhereRelation('course', 'teacher_id', $user->id)),
            );
    }

    public static function form(Schema $schema): Schema
    {
        $user = auth()->user();

        return $schema
            ->components([
                Select::make('study_group_id')
                    ->label(__('Group'))
                    ->relationship('studyGroup', 'name', fn (Builder $query) => $query->when(
                        $user instanceof User && $user->role === UserRole::Teacher,
                        fn (Builder $query) => $query->where('teacher_id', $user->id),
                    ))
                    ->searchable()
                    ->preload()
                    ->live()
                    ->requiredWithout('course_id')
                    ->hidden(fn (Get $get): bool => filled($get('course_id')))
                    ->disabledOn('edit'),
                Select::make('course_id')
                    ->label(__('Or an online course'))
                    ->helperText(__('For an exam taken by the course\'s students.'))
                    ->relationship('course', 'title', fn (Builder $query) => $query->when(
                        $user instanceof User && $user->role === UserRole::Teacher,
                        fn (Builder $query) => $query->where('teacher_id', $user->id),
                    ))
                    ->searchable()
                    ->preload()
                    ->live()
                    ->hidden(fn (Get $get): bool => filled($get('study_group_id')))
                    ->disabledOn('edit'),
                TextInput::make('title')
                    ->label(__('Title'))
                    ->placeholder('امتحان الشهر - الباب الأول')
                    ->required()
                    ->maxLength(255),
                DatePicker::make('held_on')
                    ->label(__('Date'))
                    ->default(today())
                    ->required(),
                TextInput::make('max_score')
                    ->label(__('Full mark'))
                    ->helperText(fn (Get $get): ?string => $get('is_online') ? __('For online exams it is recalculated from the questions\' marks.') : null)
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(1000)
                    ->default(20)
                    ->required()
                    ->disabled(fn (?Exam $record): bool => (bool) $record?->results()->exists()),
                Toggle::make('is_online')
                    ->label(__('Online exam (multiple choice)'))
                    ->live()
                    ->disabled(fn (?Exam $record): bool => (bool) $record?->results()->exists()),
                DateTimePicker::make('opens_at')
                    ->label(__('Opens at'))
                    ->visible(fn (Get $get): bool => (bool) $get('is_online')),
                DateTimePicker::make('closes_at')
                    ->label(__('Closes at'))
                    ->after('opens_at')
                    ->visible(fn (Get $get): bool => (bool) $get('is_online')),
                TextInput::make('duration_minutes')
                    ->label(__('Time limit'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(600)
                    ->suffix(__('minutes'))
                    ->visible(fn (Get $get): bool => (bool) $get('is_online')),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['studyGroup:id,name', 'course:id,title'])
                ->withCount(['results as graded_count' => fn (Builder $query) => $query->whereNotNull('score')])
                ->withAvg('results as average_score', 'score'))
            ->defaultSort('held_on', 'desc')
            ->columns([
                TextColumn::make('held_on')
                    ->label(__('Date'))
                    ->date('D j M Y')
                    ->sortable(),
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->searchable(),
                TextColumn::make('audience')
                    ->label(__('Group'))
                    ->state(fn (Exam $record): string => $record->audienceName())
                    ->description(fn (Exam $record): ?string => $record->is_online ? __('Online') : null),
                TextColumn::make('max_score')
                    ->label(__('Full mark'))
                    ->formatStateUsing(fn (string $state): string => (string) (float) $state),
                TextColumn::make('graded_count')
                    ->label(__('Graded')),
                TextColumn::make('average_score')
                    ->label(__('Average'))
                    ->formatStateUsing(fn (?string $state): string => (string) round((float) $state, 1))
                    ->placeholder('—'),
                IconColumn::make('published_at')
                    ->label(__('Sent to parents'))
                    ->boolean()
                    ->state(fn (Exam $record): bool => $record->isPublished()),
            ])
            ->filters([
                SelectFilter::make('studyGroup')
                    ->label(__('Group'))
                    ->relationship('studyGroup', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordUrl(fn (Exam $record): string => self::getUrl('grades', ['record' => $record]))
            ->recordActions([
                Action::make('questions')
                    ->label(__('Questions'))
                    ->icon(Heroicon::OutlinedQueueList)
                    ->color('gray')
                    ->visible(fn (Exam $record): bool => $record->is_online)
                    ->url(fn (Exam $record): string => self::getUrl('questions', ['record' => $record])),
                Action::make('grades')
                    ->label(__('Grades'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Exam $record): string => self::getUrl('grades', ['record' => $record])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageExams::route('/'),
            'grades' => EnterGrades::route('/{record}/grades'),
            'questions' => EditQuestions::route('/{record}/questions'),
        ];
    }
}
