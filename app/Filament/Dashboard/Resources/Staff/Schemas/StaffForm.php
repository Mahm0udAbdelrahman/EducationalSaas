<?php

namespace App\Filament\Dashboard\Resources\Staff\Schemas;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Rules\EgyptianPhone;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Operation;
use Illuminate\Validation\Rules\Password;

class StaffForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Account'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->label(__('Name'))
                            ->required()
                            ->maxLength(255),
                        Select::make('role')
                            ->label(__('Role'))
                            ->options([
                                UserRole::Teacher->value => UserRole::Teacher->getLabel(),
                                UserRole::Assistant->value => UserRole::Assistant->getLabel(),
                            ])
                            ->required(),
                        TextInput::make('phone')
                            ->label(__('Mobile number'))
                            ->tel()
                            ->required()
                            ->rule(new EgyptianPhone)
                            ->unique(ignoreRecord: true),
                        TextInput::make('email')
                            ->label(__('Email'))
                            ->email()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('password')
                            ->label(__('Password'))
                            ->password()
                            ->revealable()
                            ->rule(Password::defaults())
                            ->required(fn (string $operation): bool => $operation === Operation::Create->value)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === Operation::Edit->value
                                ? __('Leave empty to keep the current password.')
                                : null),
                    ]),
                Section::make(__('Permissions'))
                    ->description(__('The owner always has every permission.'))
                    ->columnSpanFull()
                    ->schema([
                        CheckboxList::make('permissions')
                            ->hiddenLabel()
                            ->options(Permission::class)
                            ->columns(2),
                    ]),
            ]);
    }
}
