<?php

namespace App\Filament\Dashboard\Resources\StudyGroups\Schemas;

use App\Actions\Groups\FindScheduleConflicts;
use App\Data\ScheduleSlot;
use App\Enums\BillingCycle;
use App\Enums\TenantType;
use App\Enums\Weekday;
use App\Models\StudyGroup;
use Closure;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class StudyGroupForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Group details'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->placeholder('فيزياء 3 ث - مجموعة السبت')
                            ->required()
                            ->maxLength(255),
                        Select::make('teacher_id')
                            ->label(__('Teacher'))
                            ->relationship('teacher', 'name', modifyQueryUsing: fn (Builder $query) => $query->teachers())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live(),
                        Select::make('subject_id')
                            ->label(__('Subject'))
                            ->relationship('subject', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('stage_id')
                            ->label(__('Stage'))
                            ->relationship('stage', 'name', modifyQueryUsing: fn (Builder $query) => $query->orderBy('sort_order'))
                            ->preload()
                            ->required(),
                        TextInput::make('capacity')
                            ->label(__('Capacity'))
                            ->helperText(__('Leave empty for no limit.'))
                            ->integer()
                            ->minValue(1),
                        Toggle::make('is_active')
                            ->label(__('Active'))
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make(__('Pricing'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('billing_cycle')
                            ->label(__('Billing'))
                            ->options(BillingCycle::class)
                            ->default(BillingCycle::Monthly)
                            ->required(),
                        TextInput::make('price')
                            ->label(__('Price'))
                            ->numeric()
                            ->minValue(0)
                            ->suffix(__('EGP'))
                            ->required(),
                        TextInput::make('center_share_percentage')
                            ->label(__('Center share'))
                            ->helperText(__('The rest goes to the teacher.'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->default(0)
                            ->required()
                            ->visible(fn (): bool => tenancy()->tenant?->type === TenantType::Center),
                    ]),
                Section::make(__('Weekly schedule'))
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('schedules')
                            ->hiddenLabel()
                            ->relationship()
                            ->columns(4)
                            ->defaultItems(1)
                            ->addActionLabel(__('Add a time slot'))
                            ->rule(self::noScheduleConflicts(...))
                            ->schema([
                                Select::make('day_of_week')
                                    ->label(__('Day'))
                                    ->options(Weekday::class)
                                    ->required(),
                                TimePicker::make('starts_at')
                                    ->label(__('From'))
                                    ->seconds(false)
                                    ->required(),
                                TimePicker::make('ends_at')
                                    ->label(__('To'))
                                    ->seconds(false)
                                    ->required(),
                                Select::make('room_id')
                                    ->label(__('Room'))
                                    ->relationship('room', 'name')
                                    ->preload(),
                            ]),
                    ]),
            ]);
    }

    /**
     * Validates the whole schedule at once, so slots are checked against each other and against other groups.
     */
    private static function noScheduleConflicts(Get $get, ?StudyGroup $record): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
            $slots = collect($value)
                ->filter(fn (array $item): bool => filled($item['day_of_week'] ?? null) && filled($item['starts_at'] ?? null) && filled($item['ends_at'] ?? null))
                ->map(fn (array $item): ScheduleSlot => ScheduleSlot::fromFormItem($item))
                ->values()
                ->all();

            $conflicts = app(FindScheduleConflicts::class)->handle(
                slots: $slots,
                teacherId: filled($get('teacher_id')) ? (int) $get('teacher_id') : null,
                ignoredGroupId: $record?->getKey(),
            );

            foreach ($conflicts as $conflict) {
                $fail($conflict);
            }
        };
    }
}
