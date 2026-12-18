<?php

namespace App\Filament\Dashboard\Resources\GuardianMessages;

use App\Enums\GuardianMessageStatus;
use App\Enums\GuardianMessageType;
use App\Enums\MessageChannel;
use App\Enums\NavigationGroup;
use App\Filament\Dashboard\Resources\GuardianMessages\Pages\ManageGuardianMessages;
use App\Jobs\SendGuardianMessage;
use App\Models\GuardianMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class GuardianMessageResource extends Resource
{
    protected static ?string $model = GuardianMessage::class;

    protected static ?string $slug = 'messages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Students;

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return __('Parent message');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Parent messages');
    }

    public static function getNavigationBadge(): ?string
    {
        $failed = GuardianMessage::query()->where('status', GuardianMessageStatus::Failed)->where('created_at', '>=', now()->subDays(7))->count();

        return $failed > 0 ? (string) $failed : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('Failed in the last 7 days');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'guardian']))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label(__('Date'))
                    ->dateTime('j M Y g:i A'),
                TextColumn::make('student.name')
                    ->label(__('Student'))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('guardian.name')
                    ->label(__('Parent'))
                    ->description(fn (GuardianMessage $record): string => '0'.substr($record->phone, 2))
                    ->placeholder('—')
                    ->searchable(),
                TextColumn::make('type')
                    ->label(__('Message'))
                    ->badge(),
                TextColumn::make('channel')
                    ->label(__('Via'))
                    ->badge(),
                TextColumn::make('body')
                    ->label(__('Text'))
                    ->limit(50)
                    ->tooltip(fn (GuardianMessage $record): string => $record->body),
                TextColumn::make('status')
                    ->label(__('Status'))
                    ->badge()
                    ->tooltip(fn (GuardianMessage $record): ?string => $record->error),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(GuardianMessageStatus::class),
                SelectFilter::make('type')
                    ->label(__('Message'))
                    ->options(GuardianMessageType::alertOptions()),
            ])
            ->recordActions([
                Action::make('resend')
                    ->label(__('Resend'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('gray')
                    ->authorize(fn (GuardianMessage $record): bool => auth()->user()->can('resend', $record))
                    ->action(function (GuardianMessage $record): void {
                        $record->update(['status' => GuardianMessageStatus::Pending, 'channel' => MessageChannel::WhatsApp, 'error' => null]);

                        SendGuardianMessage::dispatch($record);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGuardianMessages::route('/'),
        ];
    }
}
