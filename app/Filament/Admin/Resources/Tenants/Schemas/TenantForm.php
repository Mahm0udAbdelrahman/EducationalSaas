<?php

namespace App\Filament\Admin\Resources\Tenants\Schemas;

use App\Data\NewTenant;
use App\Enums\TenantStatus;
use App\Enums\TenantType;
use App\Models\Plan;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;

/**
 * Creating provisions a database and an owner account; editing only touches the central record.
 */
class TenantForm
{
    public static function configure(Schema $schema): Schema
    {
        $rules = NewTenant::rules();

        return $schema
            ->components([
                Section::make(__('Platform'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->rules($rules['name']),
                        TextInput::make('id')
                            ->label(__('Identifier'))
                            ->helperText(__('Lowercase English letters, numbers and underscores. It cannot be changed later.'))
                            ->rules($rules['id'])
                            ->visibleOn(Operation::Create),
                        Select::make('type')
                            ->label(__('Type'))
                            ->options(TenantType::class)
                            ->default(TenantType::Center)
                            ->rules($rules['type'])
                            ->visibleOn(Operation::Create),
                        TagsInput::make('domains')
                            ->label(__('Domains'))
                            ->placeholder('mostkbal.com')
                            ->rules($rules['domains'])
                            ->nestedRecursiveRules($rules['domains.*'])
                            ->visibleOn(Operation::Create),
                        Select::make('status')
                            ->label(__('Status'))
                            ->options(TenantStatus::class)
                            ->required()
                            ->visibleOn(Operation::Edit),
                    ]),
                Section::make(__('Subscription'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('plan_id')
                            ->label(__('Plan'))
                            ->options(fn (): array => Plan::query()->orderBy('sort_order')->pluck('name', 'id')->all())
                            ->helperText(__('Leave empty for no limits.'))
                            ->rules($rules['plan_id']),
                        Toggle::make('starts_with_trial')
                            ->label(__('Start with a free trial of :days days', ['days' => config('subscriptions.trial_days')]))
                            ->helperText(__('Turn off to give free access that never expires.'))
                            ->default(true)
                            ->visibleOn(Operation::Create),
                        DateTimePicker::make('trial_ends_at')
                            ->label(__('Free trial ends'))
                            ->visibleOn(Operation::Edit),
                        DateTimePicker::make('subscription_ends_at')
                            ->label(__('Paid until'))
                            ->helperText(__('Set automatically when you record a payment. Empty both dates for free access.'))
                            ->visibleOn(Operation::Edit),
                    ]),
                Section::make(__('Owner account'))
                    ->description(__('The owner signs in to the platform dashboard with this mobile number or email.'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->visibleOn(Operation::Create)
                    ->schema([
                        TextInput::make('owner_name')
                            ->label(__('Name'))
                            ->rules($rules['owner_name']),
                        TextInput::make('owner_phone')
                            ->label(__('Mobile number'))
                            ->tel()
                            ->rules($rules['owner_phone']),
                        TextInput::make('owner_email')
                            ->label(__('Email'))
                            ->email()
                            ->rules($rules['owner_email']),
                        TextInput::make('owner_password')
                            ->label(__('Password'))
                            ->password()
                            ->revealable()
                            ->rules($rules['owner_password']),
                    ]),
            ]);
    }
}
