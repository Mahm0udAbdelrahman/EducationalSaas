<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TenantType: string implements HasColor, HasLabel
{
    case Center = 'center';
    case Teacher = 'teacher';

    public function getLabel(): string
    {
        return __($this->name);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Center => 'primary',
            self::Teacher => 'info',
        };
    }
}
