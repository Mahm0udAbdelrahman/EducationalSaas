<?php

namespace App\Filament\Dashboard\Resources\Students\Pages;

use App\Actions\Students\ImportStudents;
use App\Data\StudentImportResult;
use App\Enums\Permission;
use App\Exceptions\InvalidImportFile;
use App\Filament\Dashboard\Resources\Students\StudentResource;
use App\Models\Stage;
use App\Models\Student;
use App\Models\StudyGroup;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            ActionGroup::make([
                $this->importAction(),
                $this->downloadTemplateAction(),
            ])
                ->label(__('Excel'))
                ->icon(Heroicon::OutlinedTableCells)
                ->button()
                ->color('gray'),
        ];
    }

    private function importAction(): Action
    {
        return Action::make('import')
            ->label(__('Import students from Excel'))
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->authorize(fn (): bool => auth()->user()->can('create', Student::class))
            ->modalDescription(__('Each row becomes a student. Rows with a guardian mobile also create the guardian, or link the existing one.'))
            ->modalSubmitActionLabel(__('Import'))
            ->schema([
                FileUpload::make('file')
                    ->label(__('File'))
                    ->helperText(__('Excel (.xlsx) or CSV, up to :count students.', ['count' => ImportStudents::MAX_ROWS]))
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/csv',
                        'text/plain',
                    ])
                    ->maxSize(5 * 1024)
                    ->storeFiles(false)
                    ->required(),
                Select::make('stage_id')
                    ->label(__('Default stage'))
                    ->helperText(__('Used for rows without a stage.'))
                    ->options(fn (): array => Stage::query()->orderBy('sort_order')->pluck('name', 'id')->all()),
                Select::make('study_group_id')
                    ->label(__('Enroll them in a group'))
                    ->options(fn (): array => StudyGroup::query()->active()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->visible(fn (): bool => auth()->user()->hasPermission(Permission::ManageGroups)),
            ])
            ->action(function (array $data, Action $action, ImportStudents $importStudents): void {
                /** @var TemporaryUploadedFile $file */
                $file = $data['file'];

                try {
                    $result = $importStudents->handle(
                        path: $file->getRealPath(),
                        extension: $file->getClientOriginalExtension(),
                        defaultStage: Stage::query()->find($data['stage_id'] ?? null),
                        group: filled($data['study_group_id'] ?? null) && auth()->user()->hasPermission(Permission::ManageGroups)
                            ? StudyGroup::query()->active()->find($data['study_group_id'])
                            : null,
                    );
                } catch (InvalidImportFile $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    $action->halt();
                } finally {
                    $file->delete();
                }

                $this->notifyResult($result);
            });
    }

    private function downloadTemplateAction(): Action
    {
        return Action::make('downloadTemplate')
            ->label(__('Download the template'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->authorize(fn (): bool => auth()->user()->can('create', Student::class))
            ->action(function (ImportStudents $importStudents): BinaryFileResponse {
                $path = tempnam(sys_get_temp_dir(), 'students');
                $importStudents->writeTemplate($path);

                return response()->download($path, __('students-template').'.xlsx')->deleteFileAfterSend();
            });
    }

    /**
     * Failure reasons quote the sheet, so every line is escaped before joining them as HTML.
     */
    private function notifyResult(StudentImportResult $result): void
    {
        $lines = collect($result->failures)
            ->take(10)
            ->map(fn (array $failure): string => __('Row :row: :reason', $failure));

        if (count($result->failures) > 10) {
            $lines->push(__('…and :count more rows.', ['count' => count($result->failures) - 10]));
        }

        if ($result->notEnrolled > 0) {
            $lines->prepend(__(':count students were not enrolled because the group is full.', ['count' => $result->notEnrolled]));
        }

        Notification::make()
            ->title(__(':count students imported.', ['count' => $result->imported]))
            ->body($lines->map(e(...))->implode('<br>') ?: null)
            ->status(match (true) {
                $result->imported === 0 => 'danger',
                $lines->isNotEmpty() => 'warning',
                default => 'success',
            })
            ->persistent($lines->isNotEmpty())
            ->send();
    }
}
