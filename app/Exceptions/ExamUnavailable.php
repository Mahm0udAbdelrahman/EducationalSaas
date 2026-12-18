<?php

namespace App\Exceptions;

use RuntimeException;

class ExamUnavailable extends RuntimeException
{
    public static function notACandidate(): self
    {
        return new self(__('This exam is not available to you.'));
    }

    public static function closed(): self
    {
        return new self(__('This exam is not open right now.'));
    }
}
