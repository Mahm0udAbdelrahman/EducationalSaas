<?php

namespace App\Filament\Dashboard\Resources\Courses;

use App\Enums\NavigationGroup;
use App\Enums\UserRole;
use App\Filament\Dashboard\Resources\Courses\Pages\CreateCourse;
use App\Filament\Dashboard\Resources\Courses\Pages\EditCourse;
use App\Filament\Dashboard\Resources\Courses\Pages\ListCourses;
use App\Filament\Dashboard\Resources\Courses\RelationManagers\LessonsRelationManager;
use App\Filament\Dashboard\Resources\Courses\RelationManagers\PurchasesRelationManager;
use App\Models\Course;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlayCircle;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::OnlineLearning;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('Course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Courses');
    }

    /**
     * Teachers only see their own courses.
     *
     * @return Builder<Course>
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()->when(
            $user instanceof User && $user->role === UserRole::Teacher,
            fn (Builder $query) => $query->where('teacher_id', $user->id),
        );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('title')
                            ->label(__('Title'))
                            ->placeholder('شرح الباب الأول - فيزياء 3 ث')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label(__('Description'))
                            ->rows(3)
                            ->columnSpanFull(),
                        Select::make('stage_id')
                            ->label(__('Stage'))
                            ->relationship('stage', 'name')
                            ->placeholder(__('All stages'))
                            ->preload(),
                        Select::make('teacher_id')
                            ->label(__('Teacher'))
                            ->relationship('teacher', 'name', fn (Builder $query) => $query->teachers())
                            ->default(fn (): ?int => auth()->user()?->role === UserRole::Teacher ? auth()->id() : null)
                            ->disabled(fn (): bool => auth()->user()?->role === UserRole::Teacher)
                            ->dehydrated()
                            ->preload(),
                        TextInput::make('price')
                            ->label(__('Price'))
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->suffix(__('EGP'))
                            ->helperText(__('0 makes the course free.'))
                            ->required(),
                        TextInput::make('access_days')
                            ->label(__('Access period'))
                            ->integer()
                            ->minValue(1)
                            ->suffix(__('days'))
                            ->helperText(__('Leave empty for access as long as the course exists.')),
                        Toggle::make('is_published')
                            ->label(__('Published to students')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['stage:id,name', 'teacher:id,name'])->withCount(['lessons', 'purchases']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('Title'))
                    ->searchable(),
                TextColumn::make('stage.name')
                    ->label(__('Stage'))
                    ->placeholder(__('All stages')),
                TextColumn::make('teacher.name')
                    ->label(__('Teacher'))
                    ->placeholder('—'),
                TextColumn::make('price')
                    ->label(__('Price'))
                    ->money('EGP'),
                TextColumn::make('lessons_count')
                    ->label(__('Lessons')),
                TextColumn::make('purchases_count')
                    ->label(__('Students')),
                IconColumn::make('is_published')
                    ->label(__('Published'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            LessonsRelationManager::class,
            PurchasesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}
