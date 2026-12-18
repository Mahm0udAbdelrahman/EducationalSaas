<?php

namespace App\Data;

use App\Enums\CheckInOutcome;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Student;
use Brick\Math\BigDecimal;

final readonly class CheckInResult
{
    public function __construct(
        public CheckInOutcome $outcome,
        public ?Student $student = null,
        public ?ClassSession $session = null,
        public ?Attendance $attendance = null,
        public ?BigDecimal $balance = null,
    ) {}

    /**
     * A reminder for the door staff when the student owes money.
     */
    public function balanceWarning(): ?string
    {
        return $this->balance?->isPositive()
            ? __('Owes :amount EGP', ['amount' => $this->balance])
            : null;
    }

    public function message(): string
    {
        return match ($this->outcome) {
            CheckInOutcome::OnTime => __('Checked in to :group.', ['group' => $this->session->studyGroup->name]),
            CheckInOutcome::Late => __('Checked in late to :group.', ['group' => $this->session->studyGroup->name]),
            CheckInOutcome::AlreadyCheckedIn => __('Already checked in at :time.', ['time' => $this->attendance->checked_in_at?->format('g:i A')]),
            CheckInOutcome::NoSessionNow => __('No session for this student right now.'),
            CheckInOutcome::UnknownStudent => __('No student has this code.'),
        };
    }
}
