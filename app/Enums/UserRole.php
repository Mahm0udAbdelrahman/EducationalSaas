<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Owner = 'owner';
    case Teacher = 'teacher';
    case Assistant = 'assistant';
    case Student = 'student';
    case Guardian = 'guardian';

    /**
     * Staff roles run the center from the dashboard; students and guardians use their own portal.
     */
    public function isStaff(): bool
    {
        return in_array($this, [self::Owner, self::Teacher, self::Assistant], true);
    }

    public function getLabel(): string
    {
        return __($this->name);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Teacher => 'success',
            self::Assistant => 'info',
            self::Student, self::Guardian => 'gray',
        };
    }
}
