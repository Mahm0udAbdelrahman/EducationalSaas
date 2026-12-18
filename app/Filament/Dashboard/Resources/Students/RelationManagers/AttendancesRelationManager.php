<?php

namespace App\Filament\Dashboard\Resources\Students\RelationManagers;

use App\Enums\AttendanceStatus;
use App\Models\Student;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only attendance history of a student across all their groups.
 *
 * @property-read Student $ownerRecord
 */
class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Attendance');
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
            ->modelLabel(__('Attendance'))
            ->description(fn (): ?string => $this->attendanceRate())
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('classSession.studyGroup:id,name')
                ->join('class_sessions', 'class_sessions.id', '=', 'attendances.class_session_id')
                ->select('attendances.*'))
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('class_sessions.date')->orderByDesc('class_sessions.starts_at'))
            ->columns([
                TextColumn::make('classSession.date')
                    ->label(__('Date'))
                    ->date('D j M Y'),
                TextColumn::make('classSession.studyGroup.name')
                    ->label(__('Group')),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge(),
                TextColumn::make('checked_in_at')
                    ->label(__('Arrived at'))
                    ->time('g:i A')
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(AttendanceStatus::class),
            ]);
    }

    /**
     * Excused absences are left out, so they do not count against the student.
     */
    private function attendanceRate(): ?string
    {
        $counts = $this->ownerRecord->attendances()
            ->whereNot('status', AttendanceStatus::Excused)
            ->toBase()
            ->selectRaw('count(*) as total, sum(status in (?, ?)) as attended', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])
            ->first();

        if ((int) $counts->total === 0) {
            return null;
        }

        return __('Attendance rate: :rate% (:attended of :total sessions)', [
            'rate' => round($counts->attended / $counts->total * 100),
            'attended' => (int) $counts->attended,
            'total' => (int) $counts->total,
        ]);
    }
}
