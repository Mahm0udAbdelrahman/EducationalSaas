<?php

namespace App\Filament\Dashboard\Resources\Students\RelationManagers;

use App\Filament\Dashboard\Actions\CollectPaymentAction;
use App\Filament\Dashboard\Resources\Charges\ChargeResource;
use App\Models\Charge;
use App\Models\Student;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property-read Student $ownerRecord
 */
class ChargesRelationManager extends RelationManager
{
    protected static string $relationship = 'charges';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Charges');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('viewAny', Charge::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return ChargeResource::baseTable($table)
            ->modelLabel(__('Charge'))
            ->description(fn (): string => __('Balance due: :amount EGP', ['amount' => $this->ownerRecord->balance()]))
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->date('j M Y'),
                ...ChargeResource::chargeColumns(),
            ])
            ->headerActions([
                CollectPaymentAction::make()->forStudent(fn (): Student => $this->ownerRecord),
            ])
            ->recordActions([
                ChargeResource::waiveAction(),
            ]);
    }
}
