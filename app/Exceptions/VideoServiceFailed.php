<?php

namespace App\Exceptions;

use RuntimeException;

class VideoServiceFailed extends RuntimeException
{
    public static function notConfigured(): self
    {
        return new self(__('The video service is not configured.'));
    }
}
