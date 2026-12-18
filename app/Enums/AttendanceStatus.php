<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum AttendanceStatus: string implements HasColor, HasIcon, HasLabel
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Excused = 'excused';

    public function getLabel(): string
    {
        return match ($this) {
            self::Present => __('Present'),
            self::Late => __('Late'),
            self::Absent => __('Absent'),
            self::Excused => __('Excused'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Late => 'warning',
            self::Absent => 'danger',
            self::Excused => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Present => Heroicon::OutlinedCheckCircle,
            self::Late => Heroicon::OutlinedClock,
            self::Absent => Heroicon::OutlinedXCircle,
            self::Excused => Heroicon::OutlinedInformationCircle,
        };
    }

    /**
     * Whether the student was physically in the session.
     */
    public function attended(): bool
    {
        return $this === self::Present || $this === self::Late;
    }
}
