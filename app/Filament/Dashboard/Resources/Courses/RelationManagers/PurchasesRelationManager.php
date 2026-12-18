<?php

namespace App\Filament\Dashboard\Resources\Courses\RelationManagers;

use App\Models\Course;
use App\Models\CoursePurchase;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Who has the course. Staff can also give a student access directly, for example after cash payment.
 *
 * @property-read Course $ownerRecord
 */
class PurchasesRelationManager extends RelationManager
{
    protected static string $relationship = 'purchases';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Students');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('Student'))
            ->modifyQueryUsing(fn ($query) => $query->with('student.profile'))
            ->defaultSort('purchased_at', 'desc')
            ->columns([
                TextColumn::make('student.profile.code')
                    ->label(__('Code')),
                TextColumn::make('student.name')
                    ->label(__('Name'))
                    ->searchable(),
                TextColumn::make('price')
                    ->label(__('Paid'))
                    ->money('EGP'),
                TextColumn::make('purchased_at')
                    ->label(__('Date'))
                    ->dateTime('j M Y'),
                TextColumn::make('expires_at')
                    ->label(__('Access until'))
                    ->dateTime('j M Y')
                    ->placeholder(__('No end')),
            ])
            ->headerActions([
                Action::make('grantAccess')
                    ->label(__('Give access'))
                    ->icon(Heroicon::OutlinedKey)
                    ->schema([
                        Select::make('student_id')
                            ->label(__('Student'))
                            ->options(fn (): array => Student::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                    ])
                    ->authorize(fn (): bool => auth()->user()->can('update', $this->ownerRecord))
                    ->action(fn (array $data) => CoursePurchase::query()->updateOrCreate(
                        ['course_id' => $this->ownerRecord->getKey(), 'student_id' => $data['student_id']],
                        [
                            'price' => 0,
                            'purchased_at' => now(),
                            'expires_at' => $this->ownerRecord->access_days === null ? null : now()->addDays($this->ownerRecord->access_days),
                        ],
                    )),
            ]);
    }
}
