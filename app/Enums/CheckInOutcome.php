<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;

/**
 * What happened when a student's code was scanned at the door.
 */
enum CheckInOutcome: string implements HasColor
{
    case OnTime = 'on_time';
    case Late = 'late';
    case AlreadyCheckedIn = 'already_checked_in';
    case NoSessionNow = 'no_session_now';
    case UnknownStudent = 'unknown_student';

    public function succeeded(): bool
    {
        return $this === self::OnTime || $this === self::Late;
    }

    public function getColor(): string
    {
        return match ($this) {
            self::OnTime => 'success',
            self::Late, self::AlreadyCheckedIn => 'warning',
            self::NoSessionNow, self::UnknownStudent => 'danger',
        };
    }
}
