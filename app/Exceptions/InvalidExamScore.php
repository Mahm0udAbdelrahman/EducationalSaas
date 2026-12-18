<?php

namespace App\Exceptions;

use RuntimeException;

class InvalidExamScore extends RuntimeException
{
    public static function outOfRange(string $maxScore): self
    {
        return new self(__('The score must be between 0 and :max.', ['max' => (float) $maxScore]));
    }

    public static function notEnrolled(): self
    {
        return new self(__('The student is not one of this exam\'s candidates.'));
    }
}
