<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Days of the week, valued like Carbon's dayOfWeek and ordered as the Egyptian week (Saturday first).
 */
enum Weekday: int implements HasLabel
{
    case Saturday = 6;
    case Sunday = 0;
    case Monday = 1;
    case Tuesday = 2;
    case Wednesday = 3;
    case Thursday = 4;
    case Friday = 5;

    public function getLabel(): string
    {
        return __($this->name);
    }
}
