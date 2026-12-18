<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum GuardianRelationship: string implements HasLabel
{
    case Father = 'father';
    case Mother = 'mother';
    case Other = 'other';

    public function getLabel(): string
    {
        return __($this->name);
    }
}
