<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * Sidebar sections of the tenant dashboard, in display order.
 */
enum NavigationGroup implements HasLabel
{
    case Students;
    case Attendance;
    case Exams;
    case OnlineLearning;
    case Finance;
    case Academics;
    case Administration;

    public function getLabel(): string
    {
        return match ($this) {
            self::Students => __('Students'),
            self::Attendance => __('Attendance'),
            self::Exams => __('Exams'),
            self::OnlineLearning => __('Online learning'),
            self::Finance => __('Finance'),
            self::Academics => __('Academic management'),
            self::Administration => __('Administration'),
        };
    }
}
