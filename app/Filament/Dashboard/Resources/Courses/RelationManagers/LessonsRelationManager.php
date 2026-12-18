<?php

namespace App\Filament\Dashboard\Resources\Courses\RelationManagers;

use App\Exceptions\VideoServiceFailed;
use App\Jobs\UploadLessonVideo;
use App\Models\Course;
use App\Models\Lesson;
use App\Services\Video\BunnyStream;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The lessons of a course. A video file uploaded here is passed on to Bunny Stream in the background;
 * a video already in the Bunny library can be linked by its id instead.
 *
 * @property-read Course $ownerRecord
 */
class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Lessons');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->label(__('Title'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label(__('Description'))
                    ->rows(2)
                    ->columnSpanFull(),
                FileUpload::make('video_file')
                    ->label(__('Video file'))
                    ->disk('local')
                    ->directory('lesson-uploads')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/x-matroska', 'video/webm'])
                    ->maxSize(4 * 1024 * 1024)
                    ->helperText(__('It is sent to the video service after saving and becomes playable a few minutes later.'))
                    ->columnSpanFull(),
                TextInput::make('bunny_video_id')
                    ->label(__('Or a Bunny video ID'))
                    ->maxLength(64)
                    ->regex('/^[a-f0-9-]{36}$/'),
                Toggle::make('is_free_preview')
                    ->label(__('Free preview'))
                    ->helperText(__('Anyone who sees the course can watch this lesson.')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label(__('Title')),
                TextColumn::make('video_status')
                    ->label(__('Video'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'uploading' => __('Uploading'),
                        'processing' => __('Processing'),
                        'ready' => __('Ready'),
                        'failed' => __('Failed'),
                        default => __('Linked'),
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'ready' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder(__('No video')),
                TextColumn::make('duration_seconds')
                    ->label(__('Duration'))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '—' : gmdate($state >= 3600 ? 'G:i:s' : 'i:s', $state)),
                IconColumn::make('is_free_preview')
                    ->label(__('Free preview'))
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(fn (array $data): Lesson => $this->saveLesson(new Lesson(['course_id' => $this->ownerRecord->getKey(), 'sort_order' => (int) $this->ownerRecord->lessons()->max('sort_order') + 1]), $data)),
            ])
            ->recordActions([
                Action::make('refreshVideo')
                    ->label(__('Check video'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->visible(fn (Lesson $record): bool => $record->hasVideo() && $record->video_status !== 'ready')
                    ->action(fn (Lesson $record, BunnyStream $bunny) => $this->refreshVideo($record, $bunny)),
                EditAction::make()
                    ->using(fn (Lesson $record, array $data): Lesson => $this->saveLesson($record, $data)),
                DeleteAction::make(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveLesson(Lesson $lesson, array $data): Lesson
    {
        $uploadedFile = Arr::pull($data, 'video_file');

        if (filled($data['bunny_video_id'] ?? null) && $data['bunny_video_id'] !== $lesson->bunny_video_id) {
            $data['video_status'] = 'processing';
        }

        $lesson->fill($data)->save();

        if (filled($uploadedFile)) {
            UploadLessonVideo::dispatch($lesson, $uploadedFile);
        }

        return $lesson;
    }

    private function refreshVideo(Lesson $lesson, BunnyStream $bunny): void
    {
        try {
            $details = $bunny->videoDetails($lesson->bunny_video_id);
        } catch (VideoServiceFailed $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        $lesson->update(['video_status' => $details['status'], 'duration_seconds' => $details['duration_seconds']]);
    }
}
